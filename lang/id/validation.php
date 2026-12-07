<?php

/*
 * Pesan validasi berbahasa Indonesia (singkat dan jelas).
 * Nama kolom diambil dari validationAttributes()/attributes() masing-masing form atau dari daftar 'attributes' di bawah.
 */

return [
    'accepted' => ':Attribute harus disetujui.',
    'after' => ':Attribute harus setelah :date.',
    'after_or_equal' => ':Attribute tidak boleh sebelum :date.',
    'before' => ':Attribute harus sebelum :date.',
    'before_or_equal' => ':Attribute tidak boleh setelah :date.',
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
        'file' => 'Ukuran :attribute harus antara :min dan :max KB.',
        'string' => ':Attribute harus antara :min dan :max karakter.',
        'array' => ':Attribute harus memiliki :min sampai :max item.',
    ],
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini salah.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'file' => ':Attribute harus berupa berkas.',
    'gt' => [
        'numeric' => ':Attribute harus lebih dari :value.',
        'file' => 'Ukuran :attribute harus lebih dari :value KB.',
        'string' => ':Attribute harus lebih dari :value karakter.',
        'array' => ':Attribute harus memiliki lebih dari :value item.',
    ],
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'max' => [
        'numeric' => ':Attribute tidak boleh lebih dari :max.',
        'file' => 'Ukuran :attribute tidak boleh lebih dari :max KB.',
        'string' => ':Attribute tidak boleh lebih dari :max karakter.',
        'array' => ':Attribute tidak boleh memiliki lebih dari :max item.',
    ],
    'mimes' => ':Attribute harus berformat: :values.',
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'file' => 'Ukuran :attribute minimal :min KB.',
        'string' => ':Attribute minimal :min karakter.',
        'array' => ':Attribute minimal memiliki :min item.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi.',
    'required_unless' => ':Attribute wajib diisi.',
    'required_with' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',
    'uuid' => ':Attribute harus berupa UUID yang valid.',
    'array' => ':Attribute harus berupa daftar.',

    'password' => [
        'letters' => ':Attribute harus mengandung minimal satu huruf.',
        'mixed' => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus mengandung minimal satu angka.',
        'symbols' => ':Attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':Attribute pernah bocor di internet. Pilih kata sandi lain.',
    ],

    'custom' => [],

    'attributes' => [
        'email' => 'email',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'nama_lengkap' => 'nama lengkap',
    ],
];
