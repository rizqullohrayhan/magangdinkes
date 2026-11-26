<?php

return [
    'required' => 'Kolom :attribute wajib diisi.',
    'email' => 'Kolom :attribute harus berupa alamat email yang valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'min' => [
        'string' => 'Kolom :attribute minimal terdiri dari :min karakter.',
        'numeric' => 'Kolom :attribute minimal bernilai :min.',
    ],
    'max' => [
        'string' => 'Kolom :attribute maksimal terdiri dari :max karakter.',
        'numeric' => 'Kolom :attribute maksimal bernilai :max.',
        'file' => 'Ukuran berkas :attribute maksimal :max kilobita.',
    ],
    'mimes' => 'Berkas :attribute harus bertipe: :values.',
    'date' => 'Kolom :attribute harus berupa tanggal yang valid.',
    'after' => 'Kolom :attribute harus setelah tanggal :date.',
    'in' => 'Pilihan :attribute tidak valid.',
    'attributes' => [
        'email' => 'email',
        'password' => 'kata sandi',
        'captcha' => 'verifikasi keamanan',
        'cf-turnstile-response' => 'verifikasi keamanan',
    ],
];
