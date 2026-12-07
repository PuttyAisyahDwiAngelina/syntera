<?php

return [
    /*
     * Pendaftaran akun mandiri (halaman /daftar) selalu membuat akun berperan Cabang.
     * true  = akun baru menunggu persetujuan Utama sebelum dapat masuk (disarankan).
     * false = akun baru langsung aktif.
     */
    'registrasi_perlu_persetujuan' => (bool) env('REGISTRASI_PERLU_PERSETUJUAN', true),
];
