<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Status SPJ yang dianggap sudah cair
    |--------------------------------------------------------------------------
    | Nilai kolom spjs.status untuk SPJ yang sudah dicairkan. Sama dengan yang
    | dipakai halaman Data Anggaran ('cair'). Bisa diganti lewat .env:
    | SIPUR_STATUS_CAIR=cair
    */

    'status_cair' => env('SIPUR_STATUS_CAIR', 'cair'),


    /*
    |--------------------------------------------------------------------------
    | Ambang peringatan sisa pagu (persen)
    |--------------------------------------------------------------------------
    | Panel kuning "Sisa pagu menipis" muncul kalau sisa pagu <= ambang ini
    | dari total pagu. Panel merah muncul kalau realisasi melebihi pagu.
    */

    'ambang_peringatan' => 10,

];