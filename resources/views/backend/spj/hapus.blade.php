{{-- =========================================================
     POP UP HAPUS SPJ (khusus admin)
     Dipakai halaman SPJ LS dan SPJ SPMGU.
     Dibuka oleh tombol .js-hapus-spj (data-action, data-kode, data-bagian).
========================================================= --}}

<style>
.spj-btn-hapus{color:#dc2626 !important;border-color:#fecaca !important}
.spj-btn-hapus:hover:not(:disabled){background:#fee2e2 !important}
.spj-btn-hapus:disabled{opacity:.4;cursor:not-allowed}
.spjh-modal{position:fixed;inset:0;z-index:1060;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(15,23,42,.45)}
.spjh-modal.is-open{display:flex}
.spjh-box{width:100%;max-width:460px;max-height:92vh;overflow-y:auto;border-radius:14px;background:#fff;box-shadow:0 20px 50px rgba(15,23,42,.25);text-align:left}
.spjh-head{padding:16px 20px;border-bottom:1px solid #edf0f3}
.spjh-head h5{margin:0;font-size:16px;font-weight:700;color:#b91c1c}
.spjh-body{padding:16px 20px 4px;font-size:13px;color:#334155}
.spjh-warn{margin:0 0 14px;padding:10px 12px;border:1px solid #fecaca;border-radius:9px;background:#fef2f2;color:#b91c1c;font-size:12px}
.spjh-label{display:block;margin-bottom:6px;font-weight:600}
.spjh-input{display:block;width:100%;min-height:84px;padding:9px 11px;border:1px solid #cbd5e1;border-radius:9px;font-size:13px;resize:vertical}
.spjh-info{display:flex;justify-content:space-between;gap:10px;margin-top:5px;font-size:11.5px;color:#64748b}
.spjh-error{font-weight:600;color:#dc2626}
.spjh-foot{display:flex;justify-content:flex-end;gap:10px;padding:14px 20px 18px}
.spjh-foot button{height:38px;padding:0 18px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer}
.spjh-batal{border:1px solid #e2e8f0;background:#fff;color:#334155}
.spjh-ok{border:1px solid #dc2626;background:#dc2626;color:#fff}
.spjh-ok:disabled{opacity:.6;cursor:wait}
</style>

<div class="spjh-modal" id="spjh-modal" role="dialog" aria-modal="true" aria-labelledby="spjh-judul">
    <div class="spjh-box">
        <form method="POST" action="" id="spjh-form" novalidate>
            @csrf
            @method('DELETE')
            <input type="hidden" name="kembali" value="{{ $kembali }}">

            <div class="spjh-head">
                <h5 id="spjh-judul">Hapus SPJ</h5>
            </div>

            <div class="spjh-body">
                <p>Anda akan menghapus <strong id="spjh-kode"></strong> (Bagian <span id="spjh-bagian"></span>).</p>
                <p class="spjh-warn">
                    SPJ ini sudah berstatus cair. Data beserta dokumen dan riwayatnya akan hilang permanen
                    dan tidak bisa dikembalikan. Bagian pengaju akan mendapat notifikasi beserta alasannya.
                </p>

                <label class="spjh-label" for="spjh-alasan">Alasan penghapusan</label>
                <textarea class="spjh-input" id="spjh-alasan" name="alasan_hapus" maxlength="150" placeholder="Minimal 5 karakter"></textarea>

                <div class="spjh-info">
                    <span class="spjh-error" id="spjh-error"></span>
                    <span id="spjh-hitung">0/150</span>
                </div>
            </div>

            <div class="spjh-foot">
                <button type="button" class="spjh-batal" id="spjh-batal">Batal</button>
                <button type="submit" class="spjh-ok" id="spjh-ok">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modal  = document.getElementById('spjh-modal');
    var form   = document.getElementById('spjh-form');
    var alasan = document.getElementById('spjh-alasan');
    var error  = document.getElementById('spjh-error');
    var hitung = document.getElementById('spjh-hitung');
    var ok     = document.getElementById('spjh-ok');

    function buka(btn) {
        form.setAttribute('action', btn.dataset.action);
        document.getElementById('spjh-kode').textContent = btn.dataset.kode;
        document.getElementById('spjh-bagian').textContent = btn.dataset.bagian;
        alasan.value = '';
        error.textContent = '';
        hitung.textContent = '0/150';
        ok.disabled = false;
        modal.classList.add('is-open');
        alasan.focus();
    }

    function tutup() {
        modal.classList.remove('is-open');
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-hapus-spj');
        if (btn) { buka(btn); return; }
        if (e.target === modal) tutup();
    });

    document.getElementById('spjh-batal').addEventListener('click', tutup);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutup();
    });

    alasan.addEventListener('input', function () {
        hitung.textContent = alasan.value.length + '/150';
        error.textContent = '';
    });

    form.addEventListener('submit', function (e) {
        if (alasan.value.trim().length < 5) {
            e.preventDefault();
            error.textContent = 'Alasan minimal 5 karakter.';
            alasan.focus();
            return;
        }
        ok.disabled = true;
    });
})();
</script>