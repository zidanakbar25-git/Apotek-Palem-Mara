<?php

return [
    'auth' => [
        // TBC: NFR-03 batas waktu idle sebelum sesi berakhir otomatis (menit)
        'idle_timeout_minutes' => (int) env('APOTEK_IDLE_TIMEOUT_MINUTES', 30),

        // TBC: NFR-03 batas percobaan gagal login sebelum dikunci sementara
        'login_max_attempts' => (int) env('APOTEK_LOGIN_MAX_ATTEMPTS', 5),

        // TBC: NFR-03 durasi penguncian sementara setelah gagal login berturut-turut (menit)
        'login_decay_minutes' => (int) env('APOTEK_LOGIN_DECAY_MINUTES', 15),
    ],

    'daftar_belanja' => [
        // TBC: Rumus usulan jumlah beli awal (defekta).
        // Target stok = target_stok_multiplier * stok_minimum.
        // Usulan awal = max(0, target_stok - stok_aktif) + (include_expired_replacement ? stok_kedaluwarsa : 0),
        // dengan batas bawah minimal min_qty.
        'target_stok_multiplier' => (int) env('APOTEK_DEFEKTA_TARGET_MULTIPLIER', 2),
        'include_expired_replacement' => (bool) env('APOTEK_DEFEKTA_INCLUDE_ED_REPLACEMENT', true),
        'min_qty' => (int) env('APOTEK_DEFEKTA_MIN_QTY', 1),
    ],
];
