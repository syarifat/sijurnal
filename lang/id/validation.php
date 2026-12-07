<?php

// shortcut: hanya aturan yang dipakai aplikasi ini; tambahkan bila memakai aturan baru.
return [
    'after' => ':attribute harus setelah :date.',
    'alpha_dash' => ':attribute hanya boleh huruf, angka, strip, dan garis bawah.',
    'array' => ':attribute tidak valid.',
    'before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Password lama salah.',
    'date' => ':attribute bukan tanggal yang valid.',
    'different' => ':attribute harus berbeda dari :other.',
    'file' => ':attribute harus berupa file.',
    'date_format' => 'Format :attribute harus :format.',
    'extensions' => ':attribute harus berformat :values.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'gte' => ['numeric' => ':attribute harus lebih besar atau sama dengan :value.'],
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa angka.',
    'max' => ['file' => ':attribute maksimal :max KB.', 'numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.'],
    'min' => ['array' => 'Pilih minimal :min :attribute.', 'numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.'],
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah dipakai.',
    'attributes' => [
        'kelas' => 'kelas', 'mapel_id' => 'mata pelajaran', 'tanggal' => 'tanggal',
        'jam_dari' => 'jam awal', 'jam_sampai' => 'jam akhir', 'username' => 'username', 'password' => 'password',
    ],
];
