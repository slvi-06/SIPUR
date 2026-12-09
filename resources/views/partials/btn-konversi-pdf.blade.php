{{--
    PARTIAL: Tombol Konversi PDF ke Excel (iLovePDF)

    Lokasi file : resources/views/partials/btn-konversi-pdf.blade.php
    Cara pakai  : @include('partials.btn-konversi-pdf')

    Tidak ada pengecekan role di sini, jadi SEMUA role
    (user, bagian, admin, super_admin) bisa melihat dan memakainya.

    Dibuka di TAB BARU. iLovePDF tidak otomatis mengembalikan user
    ke web ini, jadi user pindah tab sendiri setelah file Excel
    terunduh.
--}}

<a
    href="https://www.ilovepdf.com/pdf_to_excel"
    target="_blank"
    rel="noopener noreferrer"
    class="btn btn-outline-success"
    title="Buka iLovePDF di tab baru untuk konversi PDF ke Excel"
>
    <i class="fas fa-file-pdf"></i>
    Konversi PDF ke Excel
</a>