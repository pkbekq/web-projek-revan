<?php

/*
|--------------------------------------------------------------------------
| Pesan Validasi (Bahasa Indonesia)
|--------------------------------------------------------------------------
|
| Terjemahan untuk aturan validasi yang dipakai aplikasi buku tamu.
| Aturan lain otomatis memakai fallback bahasa Inggris.
|
*/

return [
    'required' => 'Kolom :attribute wajib diisi.',
    'required_if' => 'Kolom :attribute wajib diisi.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'email' => 'Format :attribute tidak valid.',
    'date' => 'Kolom :attribute harus berupa tanggal yang valid.',
    'array' => 'Kolom :attribute harus berupa daftar.',
    'boolean' => 'Kolom :attribute harus bernilai ya atau tidak.',
    'in' => 'Pilihan :attribute tidak valid.',
    'max' => [
        'array' => 'Kolom :attribute tidak boleh lebih dari :max item.',
        'file' => 'Ukuran :attribute tidak boleh lebih dari :max kilobyte.',
        'numeric' => 'Kolom :attribute tidak boleh lebih dari :max.',
        'string' => 'Kolom :attribute tidak boleh lebih dari :max karakter.',
    ],
    'min' => [
        'array' => 'Kolom :attribute minimal berisi :min item.',
        'file' => 'Ukuran :attribute minimal :min kilobyte.',
        'numeric' => 'Kolom :attribute minimal :min.',
        'string' => 'Kolom :attribute minimal :min karakter.',
    ],

    'attributes' => [
        'name' => 'nama lengkap',
        'username' => 'username',
        'institution' => 'asal instansi',
        'meeting_with' => 'orang yang dituju',
        'visit_at' => 'tanggal dan jam kunjungan',
        'purpose' => 'tujuan kunjungan',
        'purpose_other' => 'keterangan tujuan',
        'contact' => 'nomor HP / email',
        'message' => 'pesan',
        'participants' => 'peserta',
        'participants.*' => 'nama peserta',
        'position' => 'jabatan',
        'password' => 'kata sandi',
        'email' => 'email',
    ],
];
