<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas Desa
    |--------------------------------------------------------------------------
    |
    | Digunakan oleh cetakan laporan (misalnya Laporan Realisasi APBDes).
    | Nilai dapat ditimpa melalui environment variable.
    |
    */

    'nama' => env('DESA_NAMA', 'WAINDAWULA'),

    'kecamatan' => env('DESA_KECAMATAN', 'SIOMPU'),

    'kabupaten' => env('DESA_KABUPATEN', 'BUTON SELATAN'),

    'alamat' => env('DESA_ALAMAT', 'Desa Waindawula, Kecamatan Siompu, Kabupaten Buton Selatan'),

    'logo' => env('DESA_LOGO', 'assets/images/logo-desa.png'),

    'kepala_desa' => env('DESA_KEPALA_NAMA'),

];
