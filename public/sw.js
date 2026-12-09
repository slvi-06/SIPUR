/*
 * Service Worker SIPUR - menerima dan menampilkan notifikasi push.
 * File ini HARUS berada di public/sw.js (root) supaya cakupannya seluruh situs.
 */

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

// Notifikasi masuk dari server
self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (e) {
        payload = { title: 'SIPUR', body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.registration.showNotification(payload.title || 'SIPUR', {
            body: payload.body || '',
            icon: payload.icon || '/assets/images/Logo-Sipur-mini.png',
            data: payload.data || {},
        })
    );
});

// User mengetuk notifikasi: buka (atau fokus ke) halaman tujuan
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
            for (const c of list) {
                if (c.url === url && 'focus' in c) {
                    return c.focus();
                }
            }
            return clients.openWindow(url);
        })
    );
});