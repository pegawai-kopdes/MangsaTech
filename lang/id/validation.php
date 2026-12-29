<?php

return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'email' => 'Format email tidak valid.',
    'lowercase' => ':Attribute harus menggunakan huruf kecil.',
    'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
    'current_password' => 'Kata sandi saat ini salah.',
    'unique' => ':Attribute sudah terdaftar.',
    'max' => ['string' => ':Attribute maksimal :max karakter.'],
    'min' => ['string' => ':Attribute minimal :min karakter.'],
    'attributes' => [
        'nama' => 'nama lengkap',
        'nama_usaha' => 'nama usaha',
        'password' => 'kata sandi',
        'current_password' => 'kata sandi saat ini',
        'token' => 'token pemulihan',
    ],
];
