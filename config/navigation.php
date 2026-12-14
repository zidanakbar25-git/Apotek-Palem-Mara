<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Matriks Hak Akses Fungsional (4 Peran)
    | Ref: RANCANGAN SISTEM v3.html — ROLE_PERMISSIONS
    |--------------------------------------------------------------------------
    */
    'role_permissions' => [
        'Owner' => [
            'route:dashboard',
            'route:laporan',
            'route:audit',
            'report:finance',
            'owner:readonly',
        ],
        'Apoteker' => [
            'route:dashboard',
            'route:kasir',
            'route:riwayat',
            'route:ketersediaan',
            'route:barang',
            'route:penerimaan',
            'route:stok',
            'route:belanja',
            'route:opname',
            'route:konsinyasi',
            'route:impor',
            'route:laporan',
            'route:keuangan',
            'route:akun',
            'route:audit',
            'pos:cancel_return',
            'pos:view_all',
            'barang:crud',
            'barang:price',
            'barang:category_edit',
            'penerimaan:input',
            'penerimaan:pay',
            'penerimaan:correct',
            'stok:quarantine_ed',
            'belanja:manage',
            'opname:draft',
            'opname:final',
            'konsinyasi:input',
            'konsinyasi:settle',
            'report:finance',
        ],
        'Staff' => [
            'route:barang',
            'route:penerimaan',
            'route:stok',
            'route:belanja',
            'route:opname',
            'route:konsinyasi',
            'route:impor',
            'barang:crud',
            'barang:price',
            'barang:category_edit',
            'penerimaan:input',
            'penerimaan:correct',
            'belanja:manage',
            'opname:draft',
            'konsinyasi:input',
        ],
        'Kasir' => [
            'route:kasir',
            'route:riwayat',
            'route:ketersediaan',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rute Bawaan per Peran Setelah Login
    |--------------------------------------------------------------------------
    */
    'default_routes' => [
        'Owner' => 'dashboard',
        'Apoteker' => 'dashboard',
        'Staff' => 'barang.index',
        'Kasir' => 'kasir.index',
    ],

    /*
    |--------------------------------------------------------------------------
    | Struktur Navigasi Sidebar (4 Bagian, 15 Modul)
    | Ref: RANCANGAN SISTEM v3.html — NAV_CONFIG
    |--------------------------------------------------------------------------
    */
    'sections' => [
        [
            'section' => 'Operasional & Penjualan',
            'items' => [
                [
                    'id' => 'dashboard',
                    'route' => 'dashboard',
                    'label' => 'Dashboard',
                    'icon' => 'dashboard',
                    'perm' => 'route:dashboard',
                    'desc' => 'Ringkasan penjualan, laba kotor, stok menipis, dan kedaluwarsa.',
                ],
                [
                    'id' => 'kasir',
                    'route' => 'kasir.index',
                    'label' => 'Kasir (POS)',
                    'icon' => 'pos',
                    'perm' => 'route:kasir',
                    'desc' => 'Penjualan tunai dengan pemotongan batch FEFO dan cetak struk.',
                ],
                [
                    'id' => 'riwayat',
                    'route' => 'riwayat.index',
                    'label' => 'Riwayat Transaksi',
                    'icon' => 'clock',
                    'perm' => 'route:riwayat',
                    'desc' => 'Penelusuran transaksi penjualan, cetak ulang struk, pembatalan, dan retur.',
                ],
                [
                    'id' => 'ketersediaan',
                    'route' => 'ketersediaan.index',
                    'label' => 'Cek Ketersediaan',
                    'icon' => 'search',
                    'perm' => 'route:ketersediaan',
                    'desc' => 'Pengecekan cepat status stok dan harga jual obat.',
                ],
            ],
        ],
        [
            'section' => 'Inventaris & Barang Masuk',
            'items' => [
                [
                    'id' => 'barang',
                    'route' => 'barang.index',
                    'label' => 'Data Obat & Master',
                    'icon' => 'pill',
                    'perm' => 'route:barang',
                    'desc' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
                ],
                [
                    'id' => 'penerimaan',
                    'route' => 'penerimaan.index',
                    'label' => 'Barang Masuk & Faktur',
                    'icon' => 'box',
                    'perm' => 'route:penerimaan',
                    'desc' => 'Pencatatan barang masuk, tagihan faktur, pelunasan, dan retur supplier.',
                ],
                [
                    'id' => 'stok',
                    'route' => 'stok.index',
                    'label' => 'Stok Batch & Kartu Stok',
                    'icon' => 'layers',
                    'perm' => 'route:stok',
                    'in_sidebar' => true,
                    'desc' => 'Monitoring batch, kedaluwarsa, karantina ED, dan mutasi kartu stok.',
                ],
                [
                    'id' => 'belanja',
                    'route' => 'belanja.index',
                    'label' => 'Daftar Belanja (Defekta)',
                    'icon' => 'cart',
                    'perm' => 'route:belanja',
                    'desc' => 'Daftar rencana belanja dari stok habis, menipis, maupun kedaluwarsa.',
                ],
                [
                    'id' => 'opname',
                    'route' => 'opname.index',
                    'label' => 'Stock Opname',
                    'icon' => 'clipboard',
                    'perm' => 'route:opname',
                    'desc' => 'Pencocokan stok fisik berkala sesuai rentang periode dan penyesuaian stok.',
                ],
                [
                    'id' => 'konsinyasi',
                    'route' => 'konsinyasi.index',
                    'label' => 'Konsinyasi',
                    'icon' => 'handshake',
                    'perm' => 'route:konsinyasi',
                    'desc' => 'Tagihan kontra bon dan rekap penjualan barang konsinyasi.',
                ],
                [
                    'id' => 'impor',
                    'route' => 'impor.index',
                    'label' => 'Impor Excel',
                    'icon' => 'upload',
                    'perm' => 'route:impor',
                    'desc' => 'Unduh template, validasi pratinjau, dan impor data obat serta stok awal.',
                ],
            ],
        ],
        [
            'section' => 'Laporan & Keuangan',
            'items' => [
                [
                    'id' => 'laporan',
                    'route' => 'laporan.index',
                    'label' => 'Semua Laporan',
                    'icon' => 'chart',
                    'perm' => 'route:laporan',
                    'desc' => 'Laporan operasional, laba kotor, persediaan, fakturisasi, dan rekap keuangan.',
                ],
                [
                    'id' => 'keuangan',
                    'route' => 'keuangan.index',
                    'label' => 'Pengeluaran & Kas',
                    'icon' => 'wallet',
                    'perm' => 'route:keuangan',
                    'desc' => 'Pencatatan pengeluaran operasional, COD, dan rekap kas berkala.',
                ],
            ],
        ],
        [
            'section' => 'Administrasi & Pengawasan',
            'items' => [
                [
                    'id' => 'akun',
                    'route' => 'akun.index',
                    'label' => 'Kelola Akun & Peran',
                    'icon' => 'users',
                    'perm' => 'route:akun',
                    'in_sidebar' => true,
                    'desc' => 'Pengelolaan akun petugas, hak akses peran, dan pengaturan ulang sandi.',
                ],
                [
                    'id' => 'audit',
                    'route' => 'audit.index',
                    'label' => 'Riwayat Perubahan',
                    'icon' => 'shield',
                    'perm' => 'route:audit',
                    'desc' => 'Catatan kronologis perubahan harga, penyesuaian stok, dan koreksi transaksi.',
                ],
            ],
        ],
    ],
];
