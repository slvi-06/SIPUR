/*
 * Popup ajakan notifikasi push SIPUR.
 *
 * Butuh: <meta name="csrf-token">, <meta name="vapid-key"> dan elemen
 * #sipurPushPrompt (dari resources/views/partials/push-button.blade.php)
 * dengan atribut data-user-id="{{ auth()->id() }}".
 *
 * Route yang dipakai (di dalam group auth):
 *     POST /push/subscribe     -> PushSubscriptionController@store
 *     POST /push/unsubscribe   -> PushSubscriptionController@destroy
 *
 * Alur:
 * - Sudah aktif            -> popup tidak muncul. Subscription disinkronkan
 *                             ke akun yang sedang login (aman ganti-ganti akun
 *                             di browser yang sama).
 * - Izin sudah diblokir    -> popup tidak muncul.
 * - Izin granted, sub hilang -> dipasang ulang diam-diam.
 * - Belum pernah memilih   -> popup muncul otomatis di atas halaman.
 *     YA    -> minta izin ke browser, daftarkan perangkat.
 *     TIDAK -> popup disembunyikan, muncul lagi setelah SNOOZE_DAYS hari.
 *
 * Fungsi manual (misalnya untuk menu di topbar / tombol logout):
 *     SipurPush.show();      // tampilkan popup
 *     SipurPush.hide();      // sembunyikan popup
 *     SipurPush.disable();   // matikan notifikasi di perangkat ini
 */
(function () {
    'use strict';

    const root = document.getElementById('sipurPushPrompt');
    if (!root) return;

    const vapidKey = document.querySelector('meta[name="vapid-key"]')?.content;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    // Browser tidak mendukung Web Push: diam saja
    if (
        !('serviceWorker' in navigator) ||
        !('PushManager' in window) ||
        !('Notification' in window)
    ) {
        return;
    }

    if (!vapidKey) {
        console.warn('VAPID public key belum diisi. Jalankan: php artisan webpush:vapid');
        return;
    }

    const userId = root.dataset.userId || '0';
    const SNOOZE_KEY = 'sipur_push_snooze_' + userId;
    // Satu kunci untuk semua akun: mencatat siapa pemilik subscription terakhir
    // yang dikirim ke server dari browser ini, format "userId:timestamp".
    const OWNER_KEY = 'sipur_push_owner';
    const SNOOZE_DAYS = 7;
    const RESYNC_HOURS = 24;
    const SHOW_DELAY_MS = 1500;

    const btnYes = document.getElementById('sipurPushYes');
    const btnNo = document.getElementById('sipurPushNo');

    // ---------- util ----------

    function storageGet(storage, key) {
        try {
            return storage.getItem(key);
        } catch (e) {
            return null;
        }
    }

    function storageSet(storage, key, value) {
        try {
            storage.setItem(key, value);
        } catch (e) {
            /* abaikan */
        }
    }

    function isSnoozed() {
        const until = parseInt(storageGet(localStorage, SNOOZE_KEY) || '0', 10);
        return until > Date.now();
    }

    function snooze() {
        storageSet(
            localStorage,
            SNOOZE_KEY,
            String(Date.now() + SNOOZE_DAYS * 24 * 60 * 60 * 1000)
        );
    }

    // Perlu kirim ulang ke server kalau pemilik terakhir bukan akun ini,
    // atau sudah lewat RESYNC_HOURS sejak sinkron terakhir.
    function needsSync() {
        const raw = storageGet(localStorage, OWNER_KEY);
        if (!raw) return true;

        const parts = raw.split(':');
        if (parts[0] !== userId) return true;

        const last = parseInt(parts[1] || '0', 10);
        return Date.now() - last > RESYNC_HOURS * 60 * 60 * 1000;
    }

    function markSynced() {
        storageSet(localStorage, OWNER_KEY, userId + ':' + Date.now());
    }

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = atob(base64);
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }

    function postJson(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });
    }

    function toast(icon, title) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        } else {
            alert(title);
        }
    }

    // ---------- tampil / sembunyi ----------

    function show() {
        root.classList.add('is-visible');
    }

    function hide() {
        root.classList.remove('is-visible');
    }

    // ---------- subscription ----------

    async function getSubscription() {
        const reg = await navigator.serviceWorker.getRegistration();
        return reg ? reg.pushManager.getSubscription() : null;
    }

    async function saveToServer(sub) {
        const json = sub.toJSON();
        json.encoding = (PushManager.supportedContentEncodings || ['aesgcm'])[0];

        const res = await postJson('/push/subscribe', json);

        if (!res.ok) {
            throw new Error('Server menolak subscription (HTTP ' + res.status + ')');
        }

        markSynced();
    }

    async function subscribeAndSave() {
        const reg = await navigator.serviceWorker.register('/sw.js');
        await navigator.serviceWorker.ready;

        let sub = await reg.pushManager.getSubscription();

        if (!sub) {
            sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidKey),
            });
        }

        await saveToServer(sub);
    }

    async function disable() {
        const sub = await getSubscription();
        if (!sub) return false;

        try {
            await postJson('/push/unsubscribe', { endpoint: sub.endpoint });
        } catch (e) {
            console.warn('Hapus subscription di server gagal:', e);
        }

        await sub.unsubscribe();
        storageSet(localStorage, OWNER_KEY, '');
        return true;
    }

    // ---------- tombol ----------

    if (btnYes) {
        btnYes.addEventListener('click', async function () {
            btnYes.disabled = true;
            if (btnNo) btnNo.disabled = true;

            try {
                const permission = await Notification.requestPermission();

                if (permission === 'granted') {
                    await subscribeAndSave();
                    hide();
                    toast('success', 'Notifikasi berhasil diaktifkan');
                } else if (permission === 'denied') {
                    hide();
                    toast('info', 'Notifikasi diblokir. Aktifkan lewat pengaturan situs di browser.');
                } else {
                    // Kotak izin ditutup tanpa memilih: tawarkan lagi nanti
                    hide();
                    snooze();
                }
            } catch (e) {
                console.error(e);
                toast('error', 'Gagal mengaktifkan notifikasi.');
            } finally {
                btnYes.disabled = false;
                if (btnNo) btnNo.disabled = false;
            }
        });
    }

    if (btnNo) {
        btnNo.addEventListener('click', function () {
            snooze();
            hide();
        });
    }

    // ---------- mulai ----------

    async function init() {
        // Sudah diblokir user di browser: jangan ganggu
        if (Notification.permission === 'denied') return;

        const sub = await getSubscription();

        if (sub) {
            // Sudah aktif. Pastikan subscription ini tercatat atas akun yang
            // sedang login (browser bisa dipakai bergantian beberapa akun).
            if (needsSync()) {
                try {
                    await saveToServer(sub);
                } catch (e) {
                    console.warn('Sinkron subscription gagal:', e);
                }
            }
            return;
        }

        // Izin sudah diberikan sebelumnya tapi subscription hilang: pasang diam-diam
        if (Notification.permission === 'granted') {
            try {
                await subscribeAndSave();
            } catch (e) {
                console.warn('Pasang ulang subscription gagal:', e);
            }
            return;
        }

        // Belum pernah memilih: tampilkan popup (kecuali baru saja dijawab TIDAK)
        if (isSnoozed()) return;

        setTimeout(show, SHOW_DELAY_MS);
    }

    window.SipurPush = { show: show, hide: hide, disable: disable };

    init().catch(function (e) {
        console.warn('Inisialisasi notifikasi push gagal:', e);
    });
})();