<?php

/*
|--------------------------------------------------------------------------
| Peta alamat halaman -> modul yang boleh membukanya
|--------------------------------------------------------------------------
| Dipakai middleware App\Http\Middleware\AksesModul. Admin selalu boleh.
| Aturan dibaca dari atas; yang pertama cocok dipakai. User cukup punya SALAH SATU modul di daftar.
| Alamat yang tidak cocok dengan aturan mana pun (home, dashboard, API kecil) terbuka untuk semua yang sudah login.
| Pola memakai tanda * sebagai pengganti sembarang teks, tanpa garis miring di depan.
|
| Menu baru: tambahkan alamatnya di sini supaya ikut terkunci per modul.
*/

return [

    // tegakkan = tolak (403) | catat = hanya catat di storage/logs bila akan ditolak | mati = tidak memeriksa
    'mode' => env('AKSES_MODUL', 'tegakkan'),

    // Batas submenu per user: mati | catat | tegakkan. Mulai dari catat, cek log, baru tegakkan.
    'mode_submenu' => env('AKSES_SUBMENU', 'mati'),

    // Role "gudang" tidak memakai pilihan modul untuk menu ini (sama seperti sidebar)
    'modul_bawaan_gudang' => ['master_gudang', 'pembelian', 'stok_gudang'],

    // Modul yang boleh membuka halaman proses order (dipakai bersama banyak halaman)
    'peta' => [

        // Kasdana (juga bisa dilihat dari Pemesanan / Penjualan)
        ['pola' => ['import/casdana', 'import/casdana/*'], 'modul' => ['kasdana', 'pemesanan', 'penjualan']],

        // Order Manual (Modul, Sertifikat, Kalender, Majalah) - halaman kerja dipakai alur pemesanan sampai distribusi
        ['pola' => ['order-manual', 'order-manual*'], 'modul' => ['pemesanan', 'penjualan', 'persiapan', 'qc', 'distribusi']],

        // Pemesanan: import Shop, DLC, Pasif, Kalender, Majalah
        ['pola' => ['import', 'import/*', 'dlc', 'dlc/*', 'pasif', 'pasif/*', 'kalender', 'kalender/*', 'pesanan-majalah*', 'pesanan-kalender*', 'realisasi/majalah*'],
         'modul' => ['pemesanan', 'penjualan']],

        // Souvenir Unit Aktif (titipan di Stokis): rekap, import, serah terima
        ['pola' => ['souvenir', 'souvenir/*'], 'modul' => ['penjualan', 'pemesanan', 'distribusi']],

        // Penjualan + halaman Rekap Aktual / cetak yang dipakai sepanjang alur order
        ['pola' => ['penjualan', 'penjualan/*', 'order', 'order/*'], 'modul' => ['penjualan', 'pemesanan', 'persiapan', 'qc', 'distribusi']],

        // Persiapan
        ['pola' => ['picking', 'picking/*'], 'modul' => ['persiapan', 'distribusi']],

        // QC
        ['pola' => ['qc-outgoing', 'qc-outgoing/*'], 'modul' => ['qc']],

        // Distribusi: packing + distribution order
        ['pola' => ['packing', 'packing/*', 'distribution-order', 'distribution-order/*'], 'modul' => ['distribusi', 'persiapan']],

        // Master Gudang
        ['pola' => ['pengeluaran-logistik', 'pengeluaran-logistik/*', 'warehouses', 'warehouses/*'], 'modul' => ['master_gudang']],

        // Stok & Gudang
        ['pola' => ['transfer', 'transfer/*', 'distribution', 'distribution/*', 'return-distribution', 'return-distribution/*', 'return-distribution-items/*',
                    'stock', 'stock/*', 'stock-movements*', 'stock-card*', 'stock-opname*', 'reject', 'reject/*'],
         'modul' => ['stok_gudang', 'distribusi']],

        // Pembelian
        ['pola' => ['po', 'po/*', 'gr', 'gr/*', 'penerimaan-barang*', 'quotation*'], 'modul' => ['pembelian', 'suplier']],

        // Suplier (juga dipakai alur Item)
        ['pola' => ['supplier-detail*', 'supplier-product*', 'suppliers*'], 'modul' => ['suplier', 'pembelian', 'produk']],

        // Produk
        ['pola' => ['persetujuan-item*', 'penyesuaian-harga*'], 'modul' => ['produk']],
        ['pola' => ['items', 'items/*', 'products', 'products/*', 'categories', 'categories/*'], 'modul' => ['produk', 'suplier', 'pembelian']],

        // User biMBA Shop & unit kemitraan
        ['pola' => ['user-export*', 'database-user*', 'unit-kemitraan*', 'import-user*', 'import-unit*'], 'modul' => ['user']],

        // Stokis
        ['pola' => ['stokis-mitra*', 'stokis-pasif*'], 'modul' => ['stokis']],

        // Report Pengeluaran: khusus admin
        ['pola' => ['pengeluaran', 'pengeluaran/*'], 'modul' => ['__admin__']],
    ],
];
