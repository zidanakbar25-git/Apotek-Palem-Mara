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
];
