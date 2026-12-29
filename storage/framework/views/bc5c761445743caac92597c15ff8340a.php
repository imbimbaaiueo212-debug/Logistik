<style>
    /* ===== Sidebar Home: accordion + tema navy/rust ===== */
    #home-sidebar {
        scrollbar-width: thin;
        scrollbar-color: rgba(255,255,255,0.18) transparent;
    }
    #home-sidebar::-webkit-scrollbar { width: 6px; }
    #home-sidebar::-webkit-scrollbar-thumb {
        background-color: rgba(255,255,255,0.18);
        border-radius: 9999px;
    }

    .hs-group-label {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.35);
        padding: 0 12px;
        margin-top: 18px;
        margin-bottom: 6px;
    }

    .hs-link, .hs-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        padding: 9px 12px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 500;
        color: rgba(255,255,255,0.72);
        transition: background-color .18s ease, color .18s ease, box-shadow .25s ease, transform .15s ease;
        text-align: left;
        background: none;
        border: none;
        cursor: pointer;
        position: relative;
    }
    .hs-link:hover, .hs-toggle:hover {
        background-color: rgba(255,255,255,0.06);
        color: #fff;
    }
    .hs-link:active, .hs-toggle:active {
        transform: scale(0.98);
    }
    .hs-link.active, .hs-toggle.has-active {
        background-color: rgba(232,93,42,0.16);
        color: #fff;
    }
    .hs-link.active { box-shadow: inset 3px 0 0 #E85D2A; }

    .hs-chevron { width: 14px; height: 14px; opacity: .55; flex-shrink: 0; transition: transform .25s cubic-bezier(.4,0,.2,1); }
    .hs-toggle.open .hs-chevron { transform: rotate(90deg); }

    /* ===== Efek "menyala" saat baru diklik (independen per item) ===== */
    @keyframes hsGlowPulse {
        0%   { box-shadow: 0 0 0 0 rgba(232,93,42,0.55), inset 3px 0 0 #E85D2A; }
        60%  { box-shadow: 0 0 0 8px rgba(232,93,42,0), inset 3px 0 0 #E85D2A; }
        100% { box-shadow: 0 0 0 0 rgba(232,93,42,0), inset 3px 0 0 #E85D2A; }
    }
    .hs-glow {
        animation: hsGlowPulse .55s ease-out;
    }

    /* ===== Submenu: animasi slide smooth pakai CSS Grid (tanpa JS hitung tinggi) ===== */
    .hs-sub {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows .3s cubic-bezier(.4,0,.2,1), opacity .25s ease, margin .3s ease;
        opacity: 0;
        margin: 0 0 0 30px;
    }
    .hs-sub.open {
        grid-template-rows: 1fr;
        opacity: 1;
        margin: 2px 0 4px 30px;
    }
    .hs-sub > .hs-sub-inner {
        overflow: hidden;
        padding-left: 10px;
        border-left: 1px solid rgba(255,255,255,0.12);
        min-height: 0;
    }

    .hs-sub-link {
        display: block;
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 12.5px;
        color: rgba(255,255,255,0.6);
        transition: background-color .15s ease, color .15s ease, transform .15s ease;
    }
    .hs-sub-link:hover { background-color: rgba(255,255,255,0.06); color: #fff; transform: translateX(2px); }
    .hs-sub-link:active { transform: translateX(2px) scale(0.98); }
    .hs-sub-link.active {
        color: #fff;
        font-weight: 600;
        background-color: rgba(232,93,42,0.16);
        box-shadow: inset 2px 0 0 #E85D2A;
    }

    /* Dropdown bertingkat (submenu di dalam submenu) */
    .hs-sub-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 12.5px;
        color: rgba(255,255,255,0.6);
        background: none;
        border: none;
        cursor: pointer;
        text-align: left;
        transition: background-color .18s ease, color .18s ease, box-shadow .25s ease, transform .15s ease;
    }
    .hs-sub-toggle:hover { background-color: rgba(255,255,255,0.06); color: #fff; }
    .hs-sub-toggle:active { transform: scale(0.98); }
    .hs-sub-toggle.has-active { color: #fff; font-weight: 600; }
    .hs-sub-toggle .hs-chevron { width: 12px; height: 12px; }
    .hs-sub-toggle.open .hs-chevron { transform: rotate(90deg); }

    /* Baris split: label = link ke halaman, chevron = tombol buka/tutup dropdown */
    .hs-sub-split { display: flex; align-items: center; gap: 2px; }
    .hs-sub-split > .hs-sub-link { flex: 1 1 auto; min-width: 0; }
    .hs-sub-chev {
        display: inline-flex; align-items: center; justify-content: center;
        width: 26px; height: 26px; flex-shrink: 0;
        border-radius: 8px; border: none; background: none; cursor: pointer;
        color: rgba(255,255,255,0.6);
        transition: background-color .18s ease, color .18s ease;
    }
    .hs-sub-chev:hover { background-color: rgba(255,255,255,0.06); color: #fff; }
    .hs-sub-chev .hs-chevron { width: 12px; height: 12px; }
    .hs-sub-chev.open .hs-chevron { transform: rotate(90deg); }

    .hs-sub .hs-sub { margin: 2px 0 4px 8px; }
    .hs-sub .hs-sub.open { margin: 2px 0 4px 8px; }
    .hs-sub .hs-sub > .hs-sub-inner { padding-left: 8px; }
    .hs-sub .hs-sub .hs-sub > .hs-sub-inner { padding-left: 6px; }

    .hs-sub-label {
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.32);
        padding: 8px 10px 2px;
    }
    /* lencana angka & kotak cari menu */
    .hs-badge-n {
        display: inline-block; min-width: 18px; padding: 0 6px; margin-left: 6px; border-radius: 999px;
        background: #E85D2A; color: #fff; font-size: 10.5px; font-weight: 700; line-height: 18px; text-align: center;
    }
    #hs-cari {
        width: 100%; padding: 8px 12px; border-radius: 10px; font-size: 13px; color: #fff;
        background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.10); outline: none;
    }
    #hs-cari::placeholder { color: rgba(255,255,255,0.40); }
    #hs-cari:focus { border-color: rgba(232,93,42,0.8); background: rgba(255,255,255,0.10); }
    #hs-hasil a { display: block; padding: 7px 10px; border-radius: 8px; color: rgba(255,255,255,0.85); font-size: 13px; text-decoration: none; }
    #hs-hasil a:hover, #hs-hasil a.pilih { background: rgba(255,255,255,0.10); color: #fff; }
    #hs-hasil a small { display: block; font-size: 10.5px; color: rgba(255,255,255,0.40); }
    .hs-soon {
        display: flex; align-items: center; justify-content: space-between;
        padding: 6px 10px; font-size: 12.5px; color: rgba(255,255,255,0.32); cursor: default;
    }
    .hs-badge-soon {
        font-size: 9px; font-weight: 600; padding: 1px 6px; border-radius: 999px;
        background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.4);
    }

    /* Overlay + toggle mobile */
    #home-sidebar-overlay {
        display: none;
        position: fixed; inset: 0; background: rgba(15,27,51,0.5);
        z-index: 39;
        opacity: 0;
        transition: opacity .2s ease;
    }
    #home-sidebar-overlay.open { display: block; opacity: 1; }

    #home-sidebar-toggle {
        position: fixed; top: 22px; left: 18px; z-index: 45;
        width: 40px; height: 40px; border-radius: 12px;
        background: #162749; color: #fff;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 8px 20px -8px rgba(15,27,51,0.4);
        transition: transform .15s ease;
    }
    #home-sidebar-toggle:active { transform: scale(0.92); }
    /* Tombol tutup di dalam sidebar */
#home-sidebar-close {
    width: 32px; height: 32px; margin-left: auto;
    border-radius: 10px; color: rgba(255,255,255,0.7);
    display: flex; align-items: center; justify-content: center;
    transition: background-color .15s ease, color .15s ease;
}
#home-sidebar-close:hover { background-color: rgba(255,255,255,0.08); color: #fff; }

/* Desktop: sidebar bisa disembunyikan */
.lg\:pl-64 { transition: padding-left .2s ease; }
@media (min-width: 1024px) {
    #home-sidebar-toggle { display: none; }
    body.hs-collapsed #home-sidebar-toggle { display: flex; }
    body.hs-collapsed #home-sidebar { transform: translateX(-100%); }
    body.hs-collapsed .lg\:pl-64 { padding-left: 0; }
}

    /* ===== Favorit, terakhir dibuka, mode ikon ===== */
    #hs-pintas .hs-grup { margin-bottom: 6px; }
    #hs-pintas .hs-grup .hs-group-label { margin-top: 4px; }
    #hs-pintas a { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 6px 10px; border-radius: 8px; color: rgba(255,255,255,0.82); font-size: 13px; text-decoration: none; }
    #hs-pintas a:hover { background: rgba(255,255,255,0.08); color: #fff; }
    #hs-pintas a small { display: block; font-size: 10.5px; color: rgba(255,255,255,0.38); }
    #hs-pintas .hs-bintang { opacity: .7; }
    /* pemisah antar-menu & antar-grup agar mudah dibaca */
    #hs-pintas a { border-radius: 0; padding-top: 7px; padding-bottom: 7px; }
    #hs-pintas a + a { border-top: 1px solid rgba(255,255,255,0.09); }
    #hs-pintas .hs-grup { margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.18); }
    #hs-pintas .hs-grup .hs-group-label { margin-bottom: 4px; padding-bottom: 4px; }
    #hs-pintas a:hover { border-radius: 6px; }
    .hs-bintang {
        flex: none; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center;
        border: 0; background: transparent; color: rgba(255,255,255,0.55); font-size: 14px; line-height: 1; cursor: pointer; border-radius: 6px;
    }
    .hs-bintang:hover { color: #F5B93A; background: rgba(255,255,255,0.10); }
    .hs-bintang.on { color: #F5B93A; }
    .hs-link.hs-punya-bintang, .hs-sub-link.hs-punya-bintang { position: relative; }
    .hs-link .hs-bintang.hs-b-menu, .hs-sub-link .hs-bintang.hs-b-menu {
        position: absolute; right: 4px; top: 50%; transform: translateY(-50%); display: none; background: #1d3160;
    }
    .hs-link:hover .hs-bintang.hs-b-menu, .hs-sub-link:hover .hs-bintang.hs-b-menu, .hs-bintang.hs-b-menu.on { display: inline-flex; }
    #home-sidebar-mini {
        width: 32px; height: 32px; margin-left: auto; border-radius: 10px; color: rgba(255,255,255,0.7);
        display: none; align-items: center; justify-content: center; background: none; border: 0; cursor: pointer;
    }
    #home-sidebar-mini + #home-sidebar-close { margin-left: 2px; }
    #home-sidebar-mini svg { transition: transform .2s; }
    #home-sidebar-mini:hover { background-color: rgba(255,255,255,0.08); color: #fff; }
    @media (min-width: 1024px) {
        #home-sidebar-mini { display: flex; }
        body.hs-mini #home-sidebar { width: 4rem; }
        body.hs-mini .lg\:pl-64 { padding-left: 4rem; }
        body.hs-mini #home-sidebar .hs-t,
        body.hs-mini #home-sidebar .hs-chevron,
        body.hs-mini #home-sidebar .hs-sub,
        body.hs-mini #home-sidebar .hs-group-label,
        body.hs-mini #home-sidebar .hs-badge-n,
        body.hs-mini #home-sidebar .hs-bintang,
        body.hs-mini #home-sidebar .hs-soon,
        body.hs-mini #home-sidebar #hs-cari,
        body.hs-mini #home-sidebar #hs-pintas,
        body.hs-mini #home-sidebar #hs-hasil,
        body.hs-mini #home-sidebar #home-sidebar-close,
        body.hs-mini #home-sidebar .hs-logo,
        body.hs-mini #home-sidebar .hs-sapa { display: none !important; }
        body.hs-mini #home-sidebar .hs-link,
        body.hs-mini #home-sidebar .hs-toggle { justify-content: center; padding-left: 0; padding-right: 0; }
        body.hs-mini #home-sidebar .hs-logo-bar { justify-content: center; padding-left: 0; padding-right: 0; }
        body.hs-mini #home-sidebar #home-sidebar-mini { margin-left: 0; }
        body.hs-mini #home-sidebar nav { padding-left: 6px; padding-right: 6px; }
        body.hs-mini #home-sidebar .hs-logout { width: 40px; height: 40px; padding: 0; margin: 0 auto; border-radius: 12px; }
        body.hs-mini #home-sidebar .hs-logout-wrap { padding-left: 0; padding-right: 0; }
        /* panah ciutkan menghadap ke kanan saat sidebar sedang diciutkan (artinya: klik untuk melebarkan) */
        body.hs-mini #home-sidebar #home-sidebar-mini svg { transform: rotate(180deg); }
    }
</style>


<button type="button" id="home-sidebar-toggle" aria-label="Buka menu">
    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
</button>


<div id="home-sidebar-overlay"></div>

<aside id="home-sidebar"
       class="fixed top-0 left-0 h-screen w-64 z-40 flex flex-col overflow-y-auto
              -translate-x-full lg:translate-x-0 transition-transform duration-200"
       style="background:#162749;">

    
    <div class="hs-logo-bar flex items-center px-5 py-4 border-b shrink-0" style="border-color: rgba(255,255,255,0.08);">
    <img src="<?php echo e(asset('public/assets/img/logotulisan.png')); ?>" alt="biMBA-AIUEO" class="hs-logo h-8 w-auto object-contain">
    <button type="button" id="home-sidebar-close" aria-label="Sembunyikan menu">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
    </button>
</div>

    <?php
        $__u = Auth::user();
        // Sesi habis / belum login: jangan error, anggap tamu tanpa akses modul
        if (!$__u) {
            $__u = new \App\Models\User();
            $__u->role = 'guest';
        }
    ?>

    <?php
        // Lencana angka (khusus admin): pekerjaan yang menunggu. Di-cache 2 menit supaya ringan.
        $__badge = ['jakarta' => 0, 'logistik' => 0, 'beli' => 0, 'jual' => 0, 'item' => 0];
        if ($__u->isAdmin()) {
            try {
                $__badge = \Illuminate\Support\Facades\Cache::remember('sidebar_lencana_v3', 120, function () {
                    $h = ['jakarta' => 0, 'logistik' => 0, 'beli' => 0, 'jual' => 0, 'item' => 0];
                    $skema = \Illuminate\Support\Facades\Schema::class;
                    $hitung = function (array $tabel) use ($skema) {
                        $n = 0;
                        foreach ($tabel as $t) {
                            if ($skema::hasTable($t) && $skema::hasColumn($t, 'status_sync')) {
                                $n += \Illuminate\Support\Facades\DB::table($t)->where('status_sync', 'menunggu_admin')->count();
                            }
                        }
                        return $n;
                    };
                    $h['jakarta'] = $hitung(['jakarta_aktif', 'jakarta_pasif', 'jakarta_dlc', 'jakarta_ebt', 'jakarta_inv', 'jakarta_bss']);
                    $h['logistik'] = $hitung(['logistik_aktif', 'logistik_pasif']);
                    if ($skema::hasTable('penyesuaian_harga_batches')) {
                        $b = \Illuminate\Support\Facades\DB::table('penyesuaian_harga_batches');
                        $h['beli'] = (clone $b)->where('status', 'menunggu')->count();
                        $h['jual'] = (clone $b)->where('status', 'menunggu_jual')->count();
                    }
                    if ($skema::hasTable('items') && $skema::hasColumn('items', 'persetujuan')) {
                        $h['item'] = \Illuminate\Support\Facades\DB::table('items')->where('persetujuan', 'menunggu')->count();
                    }
                    if ($skema::hasTable('item_update_usulan')) {
                        $h['item'] += \Illuminate\Support\Facades\DB::table('item_update_usulan')->where('status', 'menunggu')->count();
                    }
                    return $h;
                });
            } catch (\Throwable $e) {
                // lencana hanya tambahan: gagal hitung tidak boleh mengganggu menu
            }
        }
        $__bd = fn ($n, $judul = 'Menunggu') => $n > 0
            ? '<span class="hs-badge-n" title="' . e($judul) . '">' . ($n > 9999 ? '9.999+' : number_format($n, 0, ',', '.')) . '</span>'
            : '';
    ?>

    <nav class="flex-1 px-3 py-4">

        
        <div class="px-1 pb-3">
            <input type="search" id="hs-cari" placeholder="Cari menu…  (Ctrl+K)" autocomplete="off" aria-label="Cari menu">
        </div>
        <div id="hs-hasil" class="hidden px-1"></div>
        <div id="hs-pintas" class="px-1"></div>
        <div id="hs-isi">

        
        <a href="<?php echo e(route('home')); ?>" class="hs-link <?php echo e(request()->routeIs('home') ? 'active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v9h12v-9"/></svg>
                Home
            </span>
        </a>

        
        <?php if($__u->role === 'admin' || $__u->role === 'gudang' || $__u->hasModule('master_gudang')): ?>
        <a href="<?php echo e(route('warehouses.index')); ?>" data-modul="master_gudang" class="hs-link <?php echo e(request()->routeIs('warehouses.*', 'dashboard') ? 'active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                Master Gudang
            </span>
        </a>
        <?php endif; ?>

        
        <?php if($__u->isAdmin()): ?>
        <?php $hsPengeluaranActive = request()->routeIs('pengeluaran-logistik.*'); ?>
        <a href="<?php echo e(route('pengeluaran-logistik.index')); ?>" class="hs-link <?php echo e($hsPengeluaranActive ? 'active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4"/><path d="M12 15V8"/><path d="M16 15v-6"/></svg>
                Report Pengeluaran
            </span>
        </a>
        <?php endif; ?>

        
        <?php $hsPembelianBoleh = $__u->hasModule('suplier') || $__u->hasModule('pembelian') || $__u->isAdmin() || $__u->role === 'gudang'; ?>
        <?php if($hsPembelianBoleh): ?>
        <?php $hsPembelianActive = request()->routeIs(['quotation.*', 'po.*', 'penerimaan-barang.*', 'gr.*']); ?>
        <button type="button" data-hs-toggle="#hs-pembelian" data-modul="pembelian" class="hs-toggle <?php echo e($hsPembelianActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6h14l-1.5 8H8L6 3H3"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg>
                Pembelian
            </span>
            <svg class="hs-chevron <?php echo e($hsPembelianActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-pembelian" class="hs-sub <?php echo e($hsPembelianActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <?php if($__u->hasModule('suplier') || $__u->hasModule('pembelian')): ?>
                <a href="<?php echo e(route('quotation.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('quotation.*') ? 'active' : ''); ?>">Purchase Request (PR)</a>
                <a href="<?php echo e(route('po.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('po.*') ? 'active' : ''); ?>">Purchase Order (PO)</a>
                <?php endif; ?>
                <a href="<?php echo e(route('gr.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('gr.*') ? 'active' : ''); ?>">Stok Masuk (Penerimaan)</a>
                <?php if($__u->hasModule('suplier') || $__u->hasModule('pembelian')): ?>
                <a href="<?php echo e(route('penerimaan-barang.daftar')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penerimaan-barang.daftar', 'penerimaan-barang.arsip', 'penerimaan-barang.arsip.*') ? 'active' : ''); ?>">Rekap Penerimaan</a>
                <a href="<?php echo e(route('penerimaan-barang.rekap')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penerimaan-barang.rekap') ? 'active' : ''); ?>">Rekap Saldo per Bulan</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        
        <?php if($__u->isAdmin() || $__u->role === 'gudang' || $__u->hasModule('distribusi') || $__u->hasModule('stok_gudang')): ?>
        <?php
            $hsStokMenu = [
                ['Transfer Gudang',         'transfer.index',          ['transfer.*']],
                ['Distribusi',              'distribution.index',      ['distribution.*']],
                ['Return Distribusi',       'return-distribution.index', ['return-distribution.*']],
                ['Stok Gudang',             'stock.index',             ['stock.*', 'stock-movements.*']],
                ['Kartu Stok',              'stock-card.index',        ['stock-card.*']],
                ['Stok Opname',             'stock-opname.index',      ['stock-opname.*']],
                ['Reject Management',       'reject.index',            ['reject.*']],
            ];
            $hsStokActive = collect($hsStokMenu)->contains(fn ($m) => request()->routeIs($m[2]));
        ?>
        <button type="button" data-hs-toggle="#hs-stok" data-modul="stok_gudang" class="hs-toggle <?php echo e($hsStokActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
                Stok &amp; Gudang
            </span>
            <svg class="hs-chevron <?php echo e($hsStokActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-stok" class="hs-sub <?php echo e($hsStokActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <?php $__currentLoopData = $hsStokMenu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$hsLabel, $hsRoute, $hsPola]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if(\Illuminate\Support\Facades\Route::has($hsRoute)): ?>
                    <a href="<?php echo e(route($hsRoute)); ?>" class="hs-sub-link <?php echo e(request()->routeIs($hsPola) ? 'active' : ''); ?>"><?php echo e($hsLabel); ?></a>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <?php endif; ?>

        
        <?php if($__u->hasModule('user') || $__u->hasModule('produk') || $__u->hasModule('suplier') || $__u->hasModule('stokis')): ?>
        <p class="hs-group-label">DATABASE MASTER</p>
        <?php endif; ?>

        <?php if($__u->hasModule('user')): ?>
        
        <?php
            $hsUserActive = request()->routeIs(['user.export','unit-kemitraan.*','unit-kemitraan-user.*']);
        ?>
        <button type="button" data-hs-toggle="#hs-user" data-modul="user" class="hs-toggle <?php echo e($hsUserActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><path d="M3.5 19c0-3 2.4-5 5.5-5s5.5 2 5.5 5"/></svg>
                User
            </span>
            <svg class="hs-chevron <?php echo e($hsUserActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-user" class="hs-sub <?php echo e($hsUserActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <a href="<?php echo e(route('user.export')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('user.export') ? 'active' : ''); ?>">biMBA Shop</a>
                <a href="<?php echo e(route('unit-kemitraan.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('unit-kemitraan.*') ? 'active' : ''); ?>">Unit Kemitraan</a>
                <a href="<?php echo e(route('unit-kemitraan-user.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('unit-kemitraan-user.*') ? 'active' : ''); ?>">Unit + User Matching</a>
            </div>
        </div>
        <?php endif; ?>

        
        <?php if($__u->isAdmin()): ?>
        <a href="<?php echo e(route('users.index')); ?>" class="hs-link <?php echo e(request()->routeIs('users.*') ? 'active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/><path d="M9.5 12l2 2 3.5-4"/></svg>
                User Aplikasi
            </span>
        </a>
        <?php endif; ?>

        <?php if($__u->hasModule('produk')): ?>
        
        <?php
            $hsHargaActive = request()->routeIs(['penyesuaian-harga.*', 'penyesuaian-harga-jual.*']);
            $hsProdukActive = request()->routeIs(['products.*', 'persetujuan-item.*'])
                || (request()->routeIs('items.*') && ! request()->filled('supplier'))   // buat produk dari halaman supplier tidak menyalakan menu Produk
                || $hsHargaActive;
        ?>
        <button type="button" data-hs-toggle="#hs-produk" data-modul="produk" class="hs-toggle <?php echo e($hsProdukActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="7" width="16" height="13" rx="1.5"/><path d="M8 7V5.5A2.5 2.5 0 0 1 10.5 3h3A2.5 2.5 0 0 1 16 5.5V7"/></svg>
                Produk <?php echo $__bd($__badge['beli'] + $__badge['jual'] + $__badge['item'], 'Menunggu ACC / persetujuan'); ?>

            </span>
            <svg class="hs-chevron <?php echo e($hsProdukActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-produk" class="hs-sub <?php echo e($hsProdukActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                
                <?php $hsItemActive = (request()->routeIs('items.*') && ! request()->filled('supplier')) || request()->routeIs('persetujuan-item.*'); $hsItemData = request()->routeIs('items.*') && ! request()->filled('supplier'); ?>
                <button type="button" data-hs-toggle="#hs-item" class="hs-sub-toggle <?php echo e($hsItemActive ? 'open has-active' : ''); ?>">
                    <span>Item <?php if($__u->isAdmin()): ?> <?php echo $__bd($__badge['item'], 'Item menunggu persetujuan'); ?> <?php endif; ?></span>
                    <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                </button>
                <div id="hs-item" class="hs-sub <?php echo e($hsItemActive ? 'open' : ''); ?>">
                    <div class="hs-sub-inner">
                        
                        <?php $hsItemUpdate = request()->routeIs('items.perbarui'); $hsItemNew = $hsItemData && ! $hsItemUpdate; ?>
                        <button type="button" data-hs-toggle="#hs-data-item" class="hs-sub-toggle <?php echo e($hsItemData ? 'open has-active' : ''); ?>">
                            <span>Data Item</span>
                            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <div id="hs-data-item" class="hs-sub <?php echo e($hsItemData ? 'open' : ''); ?>">
                            <div class="hs-sub-inner">
                                <a href="<?php echo e(route('items.index')); ?>" class="hs-sub-link <?php echo e($hsItemNew ? 'active' : ''); ?>">New Item</a>
                                <a href="<?php echo e(route('items.perbarui')); ?>" class="hs-sub-link <?php echo e($hsItemUpdate ? 'active' : ''); ?>">Update Item</a>
                            </div>
                        </div>
                        <?php if($__u->isAdmin()): ?>
                        <a href="<?php echo e(route('persetujuan-item.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('persetujuan-item.*') ? 'active' : ''); ?>">Persetujuan Item <?php echo $__bd($__badge['item'], 'Item menunggu persetujuan'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if($__u->isAdmin()): ?>
                
                <button type="button" data-hs-toggle="#hs-harga" class="hs-sub-toggle <?php echo e($hsHargaActive ? 'open has-active' : ''); ?>">
                    <span>Quotation <?php echo $__bd($__badge['beli'] + $__badge['jual'], 'Menunggu ACC'); ?></span>
                    <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                </button>
                <div id="hs-harga" class="hs-sub <?php echo e($hsHargaActive ? 'open' : ''); ?>">
                    <div class="hs-sub-inner">
                        <a href="<?php echo e(route('penyesuaian-harga.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penyesuaian-harga.*') && ! request()->routeIs(['penyesuaian-harga.histori-rumus', 'penyesuaian-harga.rekap*']) ? 'active' : ''); ?>">Beli <?php echo $__bd($__badge['beli'], 'Menunggu ACC Beli'); ?></a>
                        <a href="<?php echo e(route('penyesuaian-harga-jual.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penyesuaian-harga-jual.*') ? 'active' : ''); ?>">Jual <?php echo $__bd($__badge['jual'], 'Menunggu ACC Jual'); ?></a>
                        <a href="<?php echo e(route('penyesuaian-harga.rekap')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penyesuaian-harga.rekap*') ? 'active' : ''); ?>">Rekap</a>
                        <a href="<?php echo e(route('penyesuaian-harga.histori-rumus')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penyesuaian-harga.histori-rumus') ? 'active' : ''); ?>">Histori Rumus</a>
                    </div>
                </div>
                <?php endif; ?>
                <a href="<?php echo e(route('products.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('products.*') ? 'active' : ''); ?>">Rekap Produk Master</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if($__u->hasModule('suplier')): ?>
        
        <?php
            $hsSupProdukActive = request()->routeIs('supplier-product.*')
                || (request()->routeIs('items.*') && request()->filled('supplier'));   // buat produk baru dari halaman supplier
            $hsSupActive = request()->routeIs('supplier-detail.*') || $hsSupProdukActive;
            try {
                $hsDaftarSupplier = \Illuminate\Support\Facades\DB::table('suppliers')->orderBy('nama_supplier')->get(['id', 'nama_supplier']);
            } catch (\Throwable $e) {
                $hsDaftarSupplier = collect();   // gagal baca supplier tidak boleh merusak menu
            }
        ?>
        <button type="button" data-hs-toggle="#hs-suplier" data-modul="suplier" class="hs-toggle <?php echo e($hsSupActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5 12 4l8.5 4.5-8.5 4.5-8.5-4.5Z"/><path d="M3.5 8.5v7L12 20l8.5-4.5v-7"/></svg>
                Suplier
            </span>
            <svg class="hs-chevron <?php echo e($hsSupActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-suplier" class="hs-sub <?php echo e($hsSupActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <a href="<?php echo e(route('supplier-detail.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('supplier-detail.*') ? 'active' : ''); ?>">Detail Supplier</a>

                <button type="button" data-hs-toggle="#hs-suplier-produk" class="hs-sub-toggle <?php echo e($hsSupProdukActive ? 'open has-active' : ''); ?>">
                    <span>Produk Supplier</span>
                    <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                </button>
                <div id="hs-suplier-produk" class="hs-sub <?php echo e($hsSupProdukActive ? 'open' : ''); ?>">
                    <div class="hs-sub-inner">
                        <?php $__currentLoopData = $hsDaftarSupplier; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $hsSup): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('supplier-product.index', ['supplier' => $hsSup->id])); ?>"
                               class="hs-sub-link <?php echo e($hsSupProdukActive && (int) request('supplier') === (int) $hsSup->id ? 'active' : ''); ?>"><?php echo e($hsSup->nama_supplier); ?></a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if($__u->hasModule('stokis')): ?>
        
        <?php $hsStokisActive = request()->routeIs('stokis.*', 'stokis-pasif.*'); ?>
        <button type="button" data-hs-toggle="#hs-stokis" data-modul="stokis" class="hs-toggle <?php echo e($hsStokisActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5 12 4l8 6.5"/><path d="M5.5 9.5V20h13V9.5"/></svg>
                Stokis
            </span>
            <svg class="hs-chevron <?php echo e($hsStokisActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-stokis" class="hs-sub <?php echo e($hsStokisActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <a href="<?php echo e(route('stokis.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('stokis.*') ? 'active' : ''); ?>">Aktif</a>
                <a href="<?php echo e(route('stokis-pasif.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('stokis-pasif.*') ? 'active' : ''); ?>">Pasif</a>
            </div>
        </div>
        <?php endif; ?>

        
        <?php if($__u->hasModule('pemesanan') || $__u->hasModule('kasdana') || $__u->hasModule('penjualan') || $__u->hasModule('persiapan') || $__u->hasModule('qc') || $__u->hasModule('distribusi')): ?>
        <p class="hs-group-label">ADM OPS LOGISTIK</p>
        <?php endif; ?>

        <?php if($__u->hasModule('pemesanan')): ?>
        
        <?php
            // [label, nama route, pola route untuk state aktif]
            $hsPasifMenu = [
                ['Daftar Pasif',       'import.pasif.list',         ['import.pasif.list*']],
                ['Spare Pasif 3%',     'import.pasif.spare',        ['import.pasif.spare*']],
                ['Bacaan Unit',        'import.pasif.bacaan',       ['import.pasif.bacaan*']],
                ['Import',             'import.pasif.rekap',        ['import.pasif.rekap*']],
            ];
            $hsPasifActive = request()->routeIs(['import.pasif.*']);
            $hsRacActive   = request()->routeIs(['import.report-angka-cetak*']);
            $hsRumahActive = request()->routeIs(['import.rumah-angka-cetak*']);

            $hsOps2Active = request()->routeIs([
                'ops2.*','pesanan-majalah.*','pesanan-majalah-kotamadya.*','pesanan-majalah-puw1.*',
            ]);
            $hsMajalahActive = $hsOps2Active || $hsPasifActive || $hsRacActive || $hsRumahActive || request()->routeIs([
                'order-manual.*','import.dlc.*','order-manual-majalah.*',
            ]);

            // Kalender: [label, nama route, pola route untuk state aktif]
            $hsKalPasifMenu = [
                ['Daftar Pasif',       'kalender.pasif.list',         ['kalender.pasif.list*', 'kalender.pasif.show']],
                ['Spare Pasif 3%',     'kalender.pasif.spare',        ['kalender.pasif.spare*']],
                ['Bacaan Unit',        'kalender.pasif.bacaan',       ['kalender.pasif.bacaan*']],
                ['Import',             'kalender.pasif.rekap',        ['kalender.pasif.rekap*', 'kalender.pasif.create']],
            ];
            $hsKalPasifActive = request()->routeIs(['kalender.pasif.*']);
            $hsKalRacActive   = request()->routeIs(['kalender.report-angka-cetak*']);
            $hsKalPuwActive   = request()->routeIs([
                'kalender.puw','pesanan-kalender.*','pesanan-kalender-kotamadya.*','pesanan-kalender-puw1.*',
            ]);
            $hsKalenderActive = $hsKalPuwActive || $hsKalPasifActive || $hsKalRacActive || request()->routeIs(['kalender.dlc.*', 'order-manual-kalender.*']);

            $hsPemesananActive = $hsMajalahActive || $hsKalenderActive || request()->routeIs([
                'order.index','import.bimbashop','import.bimbashop.*',
                'order-manual-modul.manual','order-manual-modul.manual.*','order-manual-modul.import-pasif','order-manual-modul.import-pasif.*','order-manual-modul.tanda-terima','order-manual-modul.tanda-terima.*',
                'order-manual-sertifikat.manual.create','order-manual-sertifikat.manual.create.*',
            ]);
        ?>
        <button type="button" data-hs-toggle="#hs-pemesanan" data-modul="pemesanan" class="hs-toggle <?php echo e($hsPemesananActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17"/><path d="M8 3v4M16 3v4"/></svg>
                Pemesanan
            </span>
            <svg class="hs-chevron <?php echo e($hsPemesananActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-pemesanan" class="hs-sub <?php echo e($hsPemesananActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <p class="hs-sub-label">Entry biMBA Shop</p>
                <a href="<?php echo e(route('import.bimbashop')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('import.bimbashop','import.bimbashop.*') ? 'active' : ''); ?>">Import biMBA Shop</a>

                <p class="hs-sub-label">Entry Manual</p>

                
                <button type="button" data-hs-toggle="#hs-majalah" class="hs-sub-toggle <?php echo e($hsMajalahActive ? 'open has-active' : ''); ?>">
                    <span>Majalah</span>
                    <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                </button>
                <div id="hs-majalah" class="hs-sub <?php echo e($hsMajalahActive ? 'open' : ''); ?>">
                    <div class="hs-sub-inner">

                        
                        <button type="button" data-hs-toggle="#hs-ops2" class="hs-sub-toggle <?php echo e($hsOps2Active ? 'open has-active' : ''); ?>">
                            <span>PUW</span>
                            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <div id="hs-ops2" class="hs-sub <?php echo e($hsOps2Active ? 'open' : ''); ?>">
                            <div class="hs-sub-inner">
                                <a href="<?php echo e(route('pesanan-majalah.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('pesanan-majalah.*') ? 'active' : ''); ?>">KORWIL</a>
                                <a href="<?php echo e(route('pesanan-majalah-kotamadya.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('pesanan-majalah-kotamadya.*') ? 'active' : ''); ?>">PINWIL</a>
                                <a href="<?php echo e(route('pesanan-majalah-puw1.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('pesanan-majalah-puw1.*') ? 'active' : ''); ?>">JABODETABEK (PUW1)</a>
                            </div>
                        </div>

                        <a href="<?php echo e(route('import.dlc.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('import.dlc.*') ? 'active' : ''); ?>">DLC</a>
                        
                        <button type="button" data-hs-toggle="#hs-pasif" class="hs-sub-toggle <?php echo e($hsPasifActive ? 'open has-active' : ''); ?>">
                            <span>Unit Pasif</span>
                            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <div id="hs-pasif" class="hs-sub <?php echo e($hsPasifActive ? 'open' : ''); ?>">
                            <div class="hs-sub-inner">
                                <?php $__currentLoopData = $hsPasifMenu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $rute, $pola]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <a href="<?php echo e(route($rute)); ?>" class="hs-sub-link <?php echo e(request()->routeIs($pola) ? 'active' : ''); ?>"><?php echo e($label); ?></a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>

                        <a href="<?php echo e(route('order-manual-majalah.manual.create')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('order-manual-majalah.*') ? 'active' : ''); ?>">Create Manual Majalah</a>

                        <a href="<?php echo e(route('import.report-angka-cetak')); ?>" class="hs-sub-link <?php echo e($hsRacActive ? 'active' : ''); ?>">Report Angka Cetak</a>
                        <a href="<?php echo e(route('import.rumah-angka-cetak')); ?>" class="hs-sub-link <?php echo e($hsRumahActive ? 'active' : ''); ?>">A3 Stokis Aktif - Logistik</a>

                    </div>
                </div>

                
                <button type="button" data-hs-toggle="#hs-kalender" class="hs-sub-toggle <?php echo e($hsKalenderActive ? 'open has-active' : ''); ?>">
                    <span>Kalender</span>
                    <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                </button>
                <div id="hs-kalender" class="hs-sub <?php echo e($hsKalenderActive ? 'open' : ''); ?>">
                    <div class="hs-sub-inner">
                        <a href="<?php echo e(route('kalender.puw')); ?>" class="hs-sub-link <?php echo e($hsKalPuwActive ? 'active' : ''); ?>">PUW</a>

                        <a href="<?php echo e(route('kalender.dlc.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('kalender.dlc.*') ? 'active' : ''); ?>">DLC</a>

                        
                        <button type="button" data-hs-toggle="#hs-kalender-pasif" class="hs-sub-toggle <?php echo e($hsKalPasifActive ? 'open has-active' : ''); ?>">
                            <span>Unit Pasif</span>
                            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <div id="hs-kalender-pasif" class="hs-sub <?php echo e($hsKalPasifActive ? 'open' : ''); ?>">
                            <div class="hs-sub-inner">
                                <?php $__currentLoopData = $hsKalPasifMenu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $rute, $pola]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <a href="<?php echo e(route($rute)); ?>" class="hs-sub-link <?php echo e(request()->routeIs($pola) ? 'active' : ''); ?>"><?php echo e($label); ?></a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>

                        <a href="<?php echo e(route('order-manual-kalender.manual.create')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('order-manual-kalender.*') ? 'active' : ''); ?>">Create Manual Kalender</a>

                        <a href="<?php echo e(route('kalender.report-angka-cetak')); ?>" class="hs-sub-link <?php echo e($hsKalRacActive ? 'active' : ''); ?>">Report Angka Cetak</a>
                    </div>
                </div>

                <a href="<?php echo e(route('order-manual-modul.manual')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('order-manual-modul.manual','order-manual-modul.manual.*') ? 'active' : ''); ?>">Order Manual</a>
                <a href="<?php echo e(route('order-manual-modul.import-pasif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('order-manual-modul.import-pasif','order-manual-modul.import-pasif.*') ? 'active' : ''); ?>">Import Order Pasif</a>
                <a href="<?php echo e(route('order-manual-modul.tanda-terima')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('order-manual-modul.tanda-terima','order-manual-modul.tanda-terima.*') ? 'active' : ''); ?>">Tanda Terima</a>
                <a href="<?php echo e(route('order-manual-sertifikat.manual.create')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('order-manual-sertifikat.manual.create','order-manual-sertifikat.manual.create.*') ? 'active' : ''); ?>">Sertifikat</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if($__u->hasModule('kasdana') || $__u->hasModule('penjualan')): ?>
        
        <?php $hsKasdanaActive = request()->routeIs(['import.casdana', 'import.casdana.*']); ?>
        <a href="<?php echo e(route('import.casdana')); ?>" data-modul="kasdana" class="hs-link <?php echo e($hsKasdanaActive ? 'active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="6" width="17" height="12" rx="2"/><path d="M3.5 10h17"/><path d="M7 15h3"/></svg>
                Kasdana
            </span>
        </a>
        <?php endif; ?>

        <?php if($__u->hasModule('penjualan')): ?>
        
        <?php
            $hsJakartaActive = request()->routeIs([
                'penjualan.jakarta',
                'order.jakarta-aktif', 'order.jakarta-aktif.*',
                'order.jakarta-pasif', 'order.jakarta-pasif.*', 'order.jakarta-pasif-printed',
                'order.jakarta-printed',
                'order.realisasi.*', 'order.realisasi-pasif.*',
            ]);
            $hsLogistikActive = request()->routeIs([
                'penjualan.logistik',
                'order.logistik-aktif', 'order.logistik-aktif.*', 'order.logistik-printed', 'order.logistik-picking-list*',
                'order.realisasi-logistik.*',
                'order.logistik-pasif', 'order.logistik-pasif.*', 'order.logistik-pasif-*',
                'order.realisasi-logistik-pasif.*',
            ]);
            $hsRekapPjActive = request()->routeIs('penjualan.rekap', 'penjualan.rekap.*');
            $hsUnitAktifActive = request()->routeIs('order-manual-modul.rekap-unit-aktif');
            $hsSouvenirActive = request()->routeIs('souvenir.*');
            $hsPenjualanActive = $hsJakartaActive || $hsLogistikActive || $hsRekapPjActive || $hsUnitAktifActive || $hsSouvenirActive;
        ?>
        <button type="button" data-hs-toggle="#hs-penjualan" data-modul="penjualan" class="hs-toggle <?php echo e($hsPenjualanActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5.5" width="17" height="13" rx="2"/><circle cx="12" cy="12" r="2.4"/></svg>
                Penjualan <?php echo $__bd($__badge['jakarta'] + $__badge['logistik'], 'Order menunggu admin'); ?>

            </span>
            <svg class="hs-chevron <?php echo e($hsPenjualanActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-penjualan" class="hs-sub <?php echo e($hsPenjualanActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                
                <?php $hsPusatActive = $hsJakartaActive || $hsLogistikActive; ?>
                <button type="button" data-hs-toggle="#hs-orderan-pusat" class="hs-sub-toggle <?php echo e($hsPusatActive ? 'open has-active' : ''); ?>">
                    <span>Orderan Pusat <?php echo $__bd($__badge['jakarta'] + $__badge['logistik'], 'Order menunggu admin'); ?></span>
                    <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
                </button>
                <div id="hs-orderan-pusat" class="hs-sub <?php echo e($hsPusatActive ? 'open' : ''); ?>">
                    <div class="hs-sub-inner">
                        <a href="<?php echo e(route('penjualan.jakarta')); ?>" class="hs-sub-link <?php echo e($hsJakartaActive ? 'active' : ''); ?>">Jakarta <?php echo $__bd($__badge['jakarta'], 'Order menunggu admin'); ?></a>
                        <a href="<?php echo e(route('penjualan.logistik')); ?>" class="hs-sub-link <?php echo e($hsLogistikActive ? 'active' : ''); ?>">Logistik <?php echo $__bd($__badge['logistik'], 'Order menunggu admin'); ?></a>
                    </div>
                </div>
                
                <a href="<?php echo e(route('penjualan.rekap')); ?>" class="hs-sub-link <?php echo e($hsRekapPjActive && ! request()->routeIs('penjualan.rekap.tahun', 'penjualan.rekap.arsip', 'penjualan.rekap.arsip.*', 'penjualan.rekap.stokis*') ? 'active' : ''); ?>">Rekap Penjualan</a>
                <a href="<?php echo e(route('penjualan.rekap.stokis')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penjualan.rekap.stokis*') ? 'active' : ''); ?>">Rekap per Stokis</a>
                <a href="<?php echo e(route('penjualan.rekap.tahun')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('penjualan.rekap.tahun', 'penjualan.rekap.arsip', 'penjualan.rekap.arsip.*') ? 'active' : ''); ?>">Daftar Rekap</a>
                
                <a href="<?php echo e(route('order-manual-modul.rekap-unit-aktif')); ?>" class="hs-sub-link <?php echo e($hsUnitAktifActive ? 'active' : ''); ?>">Rekap Unit Aktif</a>
                
                <a href="<?php echo e(route('souvenir.index')); ?>" class="hs-sub-link <?php echo e($hsSouvenirActive ? 'active' : ''); ?>">Serah Terima Souvenir</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if($__u->hasModule('persiapan')): ?>
            
            <?php $hsPersiapanActive = request()->routeIs('picking.*'); ?>
            <button type="button" data-hs-toggle="#hs-persiapan" data-modul="persiapan" class="hs-toggle <?php echo e($hsPersiapanActive ? 'open has-active' : ''); ?>">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5Z"/><path d="M4 8.5 12 13l8-4.5"/></svg>
                    Persiapan
                </span>
                <svg class="hs-chevron <?php echo e($hsPersiapanActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
            </button>
            <div id="hs-persiapan" class="hs-sub <?php echo e($hsPersiapanActive ? 'open' : ''); ?>">
                <div class="hs-sub-inner">
                    <a href="<?php echo e(route('picking.jakarta.aktif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.jakarta.aktif') ? 'active' : ''); ?>">Jakarta Aktif</a>
                    <a href="<?php echo e(route('picking.logistik.aktif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.logistik.aktif', 'picking.logistik.aktif.*') ? 'active' : ''); ?>">Logistik Aktif</a>
                    <a href="<?php echo e(route('picking.jakarta.pasif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.jakarta.pasif') && ! in_array(strtoupper((string) request('jenis')), ['DLC', 'EBT', 'INV', 'BSS'], true) ? 'active' : ''); ?>">Jakarta Pasif</a>
                    <a href="<?php echo e(route('picking.logistik.pasif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.logistik.pasif', 'picking.logistik.pasif.*') ? 'active' : ''); ?>">Logistik Pasif</a>
                    <a href="<?php echo e(route('picking.jakarta.pasif', ['jenis' => 'DLC'])); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.jakarta.pasif') && strtoupper((string) request('jenis')) === 'DLC' ? 'active' : ''); ?>">InterVio (DLC)</a>
                    <a href="<?php echo e(route('picking.jakarta.pasif', ['jenis' => 'EBT'])); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.jakarta.pasif') && strtoupper((string) request('jenis')) === 'EBT' ? 'active' : ''); ?>">English biMBA Talk</a>
                    <a href="<?php echo e(route('picking.barang.index')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('picking.barang.*') ? 'active' : ''); ?>">Barang Datang (Majalah/Kalender)</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if($__u->hasModule('qc')): ?>
        
        <?php $hsQcActive = request()->routeIs('qc-outgoing.*'); ?>
        <button type="button" data-hs-toggle="#hs-qc" data-modul="qc" class="hs-toggle <?php echo e($hsQcActive ? 'open has-active' : ''); ?>">
            <span class="inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5 19 6v6c0 4.5-3 7.5-7 8.5-4-1-7-4-7-8.5V6Z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg>
                QC
            </span>
            <svg class="hs-chevron <?php echo e($hsQcActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-qc" class="hs-sub <?php echo e($hsQcActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <a href="<?php echo e(route('qc-outgoing.jakarta-aktif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('qc-outgoing.jakarta-aktif') ? 'active' : ''); ?>">Jakarta Aktif</a>
                <a href="<?php echo e(route('qc-outgoing.jakarta-pasif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('qc-outgoing.jakarta-pasif') ? 'active' : ''); ?>">Jakarta Pasif</a>
                <?php $__currentLoopData = ['dlc' => 'InterVio (DLC)', 'ebt' => 'English biMBA Talk', 'logistik-aktif' => 'Logistik Aktif', 'logistik-pasif' => 'Logistik Pasif']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $hsKodeAlur => $hsLabelAlur): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('qc-outgoing.rumah', $hsKodeAlur)); ?>" class="hs-sub-link <?php echo e(request()->routeIs('qc-outgoing.rumah') && request()->route('sumber') === $hsKodeAlur ? 'active' : ''); ?>"><?php echo e($hsLabelAlur); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('qc-outgoing.order-manual')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('qc-outgoing.order-manual') ? 'active' : ''); ?>">Order Manual</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if($__u->hasModule('distribusi')): ?>

<?php
    $hsPackingActive = request()->routeIs('packing.*');
    $hsEkspedisiActive = request()->routeIs('distribution-order.*') && !request()->filled('ekspedisi');
    $hsServiceActive = request()->routeIs('distribution-order.*') && request()->filled('ekspedisi');
    $hsDistribusiActive = $hsPackingActive || $hsEkspedisiActive || $hsServiceActive;
?>
<button type="button" data-hs-toggle="#hs-distribusi" data-modul="distribusi" class="hs-toggle <?php echo e($hsDistribusiActive ? 'open has-active' : ''); ?>">
    <span class="inline-flex items-center gap-2">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16V7a1 1 0 0 1 1-1h9v10"/><path d="M13 10h4l4 3.5V16h-2"/><circle cx="7.5" cy="17.5" r="1.6"/><circle cx="17" cy="17.5" r="1.6"/></svg>
        Distribusi
    </span>
    <svg class="hs-chevron <?php echo e($hsDistribusiActive ? 'open' : ''); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
</button>
<div id="hs-distribusi" class="hs-sub <?php echo e($hsDistribusiActive ? 'open' : ''); ?>">
    <div class="hs-sub-inner">

        
        <button type="button" data-hs-toggle="#hs-packing" class="hs-sub-toggle <?php echo e($hsPackingActive ? 'open has-active' : ''); ?>">
            <span>Packing</span>
            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-packing" class="hs-sub <?php echo e($hsPackingActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <a href="<?php echo e(route('packing.jakarta.aktif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('packing.jakarta.aktif') ? 'active' : ''); ?>">Jakarta Aktif</a>
                <a href="<?php echo e(route('packing.jakarta-pasif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('packing.jakarta-pasif') ? 'active' : ''); ?>">Jakarta Pasif</a>
                <?php $__currentLoopData = ['dlc' => 'InterVio (DLC)', 'ebt' => 'English biMBA Talk', 'logistik-aktif' => 'Logistik Aktif', 'logistik-pasif' => 'Logistik Pasif']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $hsKodeAlur => $hsLabelAlur): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('packing.rumah', $hsKodeAlur)); ?>" class="hs-sub-link <?php echo e(request()->routeIs('packing.rumah') && request()->route('sumber') === $hsKodeAlur ? 'active' : ''); ?>"><?php echo e($hsLabelAlur); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('packing.order-manual')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('packing.order-manual') ? 'active' : ''); ?>">Order Manual</a>
            </div>
        </div>

        
        <button type="button" data-hs-toggle="#hs-ekspedisi" class="hs-sub-toggle <?php echo e($hsEkspedisiActive ? 'open has-active' : ''); ?>">
            <span>Ekspedisi</span>
            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-ekspedisi" class="hs-sub <?php echo e($hsEkspedisiActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <a href="<?php echo e(route('distribution-order.jakarta-aktif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('distribution-order.jakarta-aktif') && !request()->filled('ekspedisi') ? 'active' : ''); ?>">Jakarta Aktif</a>
                <a href="<?php echo e(route('distribution-order.jakarta-pasif')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('distribution-order.jakarta-pasif') && !request()->filled('ekspedisi') ? 'active' : ''); ?>">Jakarta Pasif</a>
                <?php $__currentLoopData = ['dlc' => 'InterVio (DLC)', 'ebt' => 'English biMBA Talk', 'logistik-aktif' => 'Logistik Aktif', 'logistik-pasif' => 'Logistik Pasif']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $hsKodeAlur => $hsLabelAlur): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('distribution-order.rumah', $hsKodeAlur)); ?>" class="hs-sub-link <?php echo e(request()->routeIs('distribution-order.rumah') && request()->route('sumber') === $hsKodeAlur ? 'active' : ''); ?>"><?php echo e($hsLabelAlur); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('distribution-order.manual')); ?>" class="hs-sub-link <?php echo e(request()->routeIs('distribution-order.manual') && !request()->filled('ekspedisi') ? 'active' : ''); ?>">Manual</a>
            </div>
        </div>

        
        <?php $ekspedisiOptions = $ekspedisiOptions ?? collect(); ?>
        <?php if($ekspedisiOptions->isNotEmpty()): ?>
        <button type="button" data-hs-toggle="#hs-service" class="hs-sub-toggle <?php echo e($hsServiceActive ? 'open has-active' : ''); ?>">
            <span>Service</span>
            <svg class="hs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <div id="hs-service" class="hs-sub <?php echo e($hsServiceActive ? 'open' : ''); ?>">
            <div class="hs-sub-inner">
                <?php $__currentLoopData = $ekspedisiOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $eks): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('distribution-order.jakarta-aktif', ['ekspedisi' => $eks])); ?>"
                       class="hs-sub-link <?php echo e(request('ekspedisi') === $eks ? 'active' : ''); ?>">
                        <?php echo e($eks); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <?php else: ?>
        <div class="hs-soon">Service <span class="hs-badge-soon">belum ada data</span></div>
        <?php endif; ?>

    </div>
</div>
<?php endif; ?>

        </div>
    </nav>

    
    <div class="hs-logout-wrap border-t p-4 shrink-0" style="border-color: rgba(255,255,255,0.08);">
        <p class="hs-sapa text-sm text-white/80 font-medium mb-2 truncate">
            Halo, <?php echo e(Auth::user()->name ?? 'Admin'); ?>

        </p>

        <form method="POST" action="<?php echo e(route('logout')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" title="Keluar dari aplikasi" aria-label="Keluar"
                    class="hs-logout flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl text-sm font-semibold text-white transition-all cursor-pointer hover:brightness-110 active:scale-95"
                    style="background:#E85D2A;">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                <span class="hs-t">Logout</span>
            </button>
        </form>
    </div>
</aside>

<?php
    // Pembatasan menu per user (pilihan submenu di Akses Modul). Admin tidak pernah dibatasi.
    $__batasMenu = (! $__u->isAdmin() && method_exists($__u, 'batasMenu')) ? $__u->batasMenu() : [];
?>
<script>window.HS_BATAS = <?php echo json_encode((object) $__batasMenu, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;</script>
<script>
/* Sidebar = sumber data pilihan akses. window.HsMenu.pohon() membaca sidebar apa adanya (dipakai halaman Akses Modul);
   window.HS_BATAS (dari server) menyembunyikan submenu yang tidak diizinkan untuk user ini. */
(function () {
    const isi = document.getElementById('hs-isi');
    if (!isi) return;
    const teks = el => { const c = el.cloneNode(true); c.querySelectorAll('.hs-badge-n, .hs-bintang, svg').forEach(x => x.remove()); return c.textContent.replace(/\s+/g, ' ').trim(); };
    const kunci = a => { try { const u = new URL(a.getAttribute('href'), location.origin); return u.pathname + u.search; } catch (e) { return ''; } };
    const target = b => { const sel = b.getAttribute('data-hs-toggle'); return sel ? document.querySelector(sel) : null; };

    function jalan(node, keluar, sudah) {
        Array.prototype.forEach.call(node.children, function (c) {
            if (c.matches('a.hs-sub-link')) { keluar.push({ label: teks(c), path: kunci(c) }); }
            else if (c.matches('.hs-sub-label')) { keluar.push({ judul: teks(c) }); }
            else if (c.matches('[data-hs-toggle]')) {
                const t = target(c); const g = { label: teks(c), anak: [] };
                if (t) { sudah.add(t); jalan(t, g.anak, sudah); }
                keluar.push(g);
            } else if (!sudah.has(c)) { jalan(c, keluar, sudah); }
        });
    }

    window.HsMenu = {
        pohon: function () {
            const hasil = [];
            isi.querySelectorAll('[data-modul]').forEach(function (el) {
                const n = { modul: el.getAttribute('data-modul'), label: teks(el), anak: [] };
                const t = el.matches('[data-hs-toggle]') ? target(el) : null;
                if (t) { jalan(t, n.anak, new Set([t])); }
                hasil.push(n);
            });
            return hasil;
        }
    };

    const batas = window.HS_BATAS || {};
    Object.keys(batas).forEach(function (m) {
        const boleh = new Set(batas[m]);
        isi.querySelectorAll('[data-modul="' + m + '"]').forEach(function (top) {
            const t = top.matches('[data-hs-toggle]') ? target(top) : null;
            if (!t) return;
            t.querySelectorAll('a.hs-sub-link').forEach(function (a) { if (!boleh.has(kunci(a))) a.remove(); });
            const kosong = box => !box.querySelector('a.hs-sub-link');
            // buang grup yang sudah kosong, dari yang terdalam
            Array.from(t.querySelectorAll('[data-hs-toggle]')).reverse().forEach(function (b) {
                const k = target(b); if (k && kosong(k)) { k.remove(); b.remove(); }
            });
            // buang judul bagian (mis. "Entry Manual") yang tidak punya isi lagi
            t.querySelectorAll('.hs-sub-inner').forEach(function (inner) {
                let adaIsi = false;
                Array.from(inner.children).reverse().forEach(function (c) {
                    if (c.matches('.hs-sub-label')) { if (!adaIsi) c.remove(); adaIsi = false; }
                    else if (c.matches('a, button, .hs-sub')) { adaIsi = true; }
                });
            });
            if (kosong(t)) { t.remove(); top.remove(); }
        });
    });
})();
</script>

<script>
(function () {
    var nav = document.querySelector('#home-sidebar nav');
    // Guard: cegah listener terpasang dobel kalau partial ini ter-include lebih dari sekali
    if (!nav || nav.dataset.hsBound === '1') return;
    nav.dataset.hsBound = '1';

    // ===== Accordion (event delegation, 1 listener untuk semua toggle) =====
    nav.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-hs-toggle]');
        if (!btn || !nav.contains(btn)) return;

        var target = document.querySelector(btn.getAttribute('data-hs-toggle'));
        if (!target) return;

        // Sumber kebenaran tunggal: state target, lalu tombol mengikuti
        var willOpen = !target.classList.contains('open');

        target.classList.toggle('open', willOpen);
        btn.classList.toggle('open', willOpen);

        // Efek "menyala" hanya saat dibuka
        if (willOpen) {
            btn.classList.remove('hs-glow');
            void btn.offsetWidth; // force reflow supaya animasi restart
            btn.classList.add('hs-glow');
            btn.addEventListener('animationend', function handler() {
                btn.classList.remove('hs-glow');
                btn.removeEventListener('animationend', handler);
            });
        }
    });

    // ===== Efek "menyala" untuk link biasa (hs-link & hs-sub-link) =====
    nav.addEventListener('click', function (e) {
        var link = e.target.closest('.hs-link, .hs-sub-link');
        if (!link || !nav.contains(link)) return;
        link.classList.remove('hs-glow');
        void link.offsetWidth;
        link.classList.add('hs-glow');
    });

        // ===== Buka/tutup sidebar (mobile: overlay, desktop: geser + simpan state) =====
    var sidebar   = document.getElementById('home-sidebar');
    var overlay   = document.getElementById('home-sidebar-overlay');
    var toggleBtn = document.getElementById('home-sidebar-toggle');
    var closeBtn  = document.getElementById('home-sidebar-close');
    var KEY = 'hs-collapsed';

    function isDesktop() { return window.innerWidth >= 1024; }
    function simpan(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }

    function openSidebar() {
        if (isDesktop()) {
            document.body.classList.remove('hs-collapsed');
            simpan('0');
        } else {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.add('open');
        }
    }
    function closeSidebar() {
        if (isDesktop()) {
            document.body.classList.add('hs-collapsed');
            simpan('1');
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.remove('open');
        }
    }

    // Pulihkan state terakhir (desktop)
    try {
        if (isDesktop() && localStorage.getItem(KEY) === '1') {
            document.body.classList.add('hs-collapsed');
        }
    } catch (e) {}

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn)  closeBtn.addEventListener('click', closeSidebar);
    if (overlay)   overlay.addEventListener('click', closeSidebar);
})();
</script>

<script>
(function () {
    const q = document.getElementById('hs-cari'), isi = document.getElementById('hs-isi'), hasil = document.getElementById('hs-hasil');
    if (!q || !isi || !hasil) return;
    const norm = t => (t || '').toLowerCase().replace(/\s+/g, ' ').trim();
    const teks = el => { const c = el.cloneNode(true); c.querySelectorAll('.hs-badge-n, .hs-bintang, svg').forEach(x => x.remove()); return c.textContent.replace(/\s+/g, ' ').trim(); };

    function jalur(a) {
        const p = [];
        let sub = a.closest('.hs-sub');
        while (sub) {
            const b = sub.previousElementSibling;
            if (b && (b.classList.contains('hs-toggle') || b.classList.contains('hs-sub-toggle'))) p.unshift(teks(b));
            sub = sub.parentElement ? sub.parentElement.closest('.hs-sub') : null;
        }
        return p;
    }

    function cari() {
        const kata = norm(q.value);
        if (!kata) { hasil.classList.add('hidden'); isi.classList.remove('hidden'); return; }
        const bagian = kata.split(' ');
        const cocok = [];
        isi.querySelectorAll('a[href]').forEach(a => {
            const nama = teks(a), j = jalur(a), gabung = norm(j.join(' ') + ' ' + nama);
            if (nama && bagian.every(k => gabung.includes(k))) cocok.push({ a, nama, j });
        });
        hasil.innerHTML = '';
        cocok.slice(0, 30).forEach((c, i) => {
            const link = document.createElement('a');
            link.href = c.a.getAttribute('href');
            if (i === 0) link.className = 'pilih';
            link.textContent = c.nama;
            if (c.j.length) { const k = document.createElement('small'); k.textContent = c.j.join(' › '); link.appendChild(k); }
            hasil.appendChild(link);
        });
        if (!cocok.length) hasil.innerHTML = '<div class="hs-soon">Menu tidak ditemukan</div>';
        isi.classList.add('hidden'); hasil.classList.remove('hidden');
    }

    q.addEventListener('input', cari);
    q.addEventListener('keydown', e => {
        if (e.key === 'Enter') { const p = hasil.querySelector('a'); if (p) { e.preventDefault(); window.location.href = p.href; } }
        if (e.key === 'Escape') { q.value = ''; cari(); q.blur(); }
    });
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); q.focus(); q.select(); }
    });
})();
</script>

<script>
(function () {
    const nav = document.querySelector('#home-sidebar nav');
    const isi = document.getElementById('hs-isi'), pintas = document.getElementById('hs-pintas'), cari = document.getElementById('hs-cari');
    if (!nav || !isi || !pintas || nav.dataset.hsFitur === '1') return;
    nav.dataset.hsFitur = '1';

    const U = 'hs:' + <?php echo json_encode((string) (Auth::id() ?? 'tamu'), 15, 512) ?> + ':';
    const baca = (k, d) => { try { const v = JSON.parse(localStorage.getItem(U + k)); return v == null ? d : v; } catch (e) { return d; } };
    const tulis = (k, v) => { try { localStorage.setItem(U + k, JSON.stringify(v)); } catch (e) {} };
    const bersih = el => { const c = el.cloneNode(true); c.querySelectorAll('.hs-badge-n, .hs-bintang, svg, small').forEach(x => x.remove()); return c.textContent.replace(/\s+/g, ' ').trim(); };
    const kunci = a => { try { const u = new URL(a.getAttribute('href'), location.href); return u.pathname + u.search; } catch (e) { return a.getAttribute('href'); } };
    function induk(a) {
        const p = []; let sub = a.closest('.hs-sub');
        while (sub) {
            const b = sub.previousElementSibling;
            if (b && (b.classList.contains('hs-toggle') || b.classList.contains('hs-sub-toggle'))) p.unshift(bersih(b));
            sub = sub.parentElement ? sub.parentElement.closest('.hs-sub') : null;
        }
        return p.join(' › ');
    }

    // ===== 4. Ingat dropdown yang terbuka =====
    const bukaTersimpan = baca('buka', []);
    bukaTersimpan.forEach(id => {
        const t = document.getElementById(id); if (!t) return;
        t.classList.add('open');
        const b = nav.querySelector('[data-hs-toggle="#' + id + '"]'); if (b) b.classList.add('open');
    });
    nav.addEventListener('click', e => {
        const btn = e.target.closest('[data-hs-toggle]'); if (!btn) return;
        const t = document.querySelector(btn.getAttribute('data-hs-toggle')); if (!t || !t.id) return;
        let daftar = baca('buka', []).filter(x => x !== t.id);
        if (t.classList.contains('open')) daftar.push(t.id);
        tulis('buka', daftar);
    });

    // ===== 3. Favorit (pin) =====
    let fav = baca('fav', []);   // [{h, t, p}]
    const adaFav = h => fav.some(f => f.h === h);
    function ubahFav(h, t, p) {
        fav = adaFav(h) ? fav.filter(f => f.h !== h) : fav.concat([{ h: h, t: t, p: p }]);
        tulis('fav', fav); tandai(); gambar();
    }
    function bintang(on) {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'hs-bintang' + (on ? ' on' : '');
        b.textContent = on ? '★' : '☆'; b.title = on ? 'Lepas dari favorit' : 'Jadikan favorit';
        return b;
    }
    function pasangBintang() {
        isi.querySelectorAll('a.hs-link[href], a.hs-sub-link[href]').forEach(a => {
            if (a.querySelector('.hs-b-menu')) return;
            a.classList.add('hs-punya-bintang');
            const b = bintang(false); b.classList.add('hs-b-menu');
            b.addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); ubahFav(kunci(a), bersih(a), induk(a)); });
            a.appendChild(b);
        });
        tandai();
    }
    function tandai() {
        isi.querySelectorAll('.hs-b-menu').forEach(b => {
            const on = adaFav(kunci(b.closest('a')));
            b.classList.toggle('on', on); b.textContent = on ? '★' : '☆'; b.title = on ? 'Lepas dari favorit' : 'Jadikan favorit';
        });
    }

    // (daftar "Terakhir dibuka" sudah dihapus; hanya Favorit yang tersisa)

    function baris(x, denganBintang) {
        const a = document.createElement('a'); a.href = x.h;
        const w = document.createElement('span'); w.textContent = x.t;
        if (x.p) { const k = document.createElement('small'); k.textContent = x.p; w.appendChild(k); }
        a.appendChild(w);
        if (denganBintang) {
            const b = bintang(true);
            b.addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); ubahFav(x.h, x.t, x.p); });
            a.appendChild(b);
        }
        return a;
    }
    function gambar() {
        pintas.innerHTML = '';
        const grup = (judul, data, bintangnya) => {
            const g = document.createElement('div'); g.className = 'hs-grup';
            const l = document.createElement('p'); l.className = 'hs-group-label'; l.textContent = judul; g.appendChild(l);
            data.forEach(x => g.appendChild(baris(x, bintangnya)));
            pintas.appendChild(g);
        };
        if (fav.length) grup('FAVORIT', fav, true);
    }
    pasangBintang(); gambar();
    if (cari) cari.addEventListener('input', () => { pintas.style.display = cari.value.trim() ? 'none' : ''; });

    // ===== 6. Sidebar diciutkan jadi ikon (desktop) =====
    isi.querySelectorAll('.hs-link > span, .hs-toggle > span').forEach(sp => {
        Array.from(sp.childNodes).forEach(n => {
            if (n.nodeType === 3 && n.textContent.trim()) {
                const w = document.createElement('span'); w.className = 'hs-t'; w.textContent = n.textContent.trim();
                sp.replaceChild(w, n);
            }
        });
    });
    isi.querySelectorAll('.hs-link, .hs-toggle').forEach(el => { const t = el.querySelector('.hs-t'); if (t && !el.title) el.title = t.textContent; });
    const tutup = document.getElementById('home-sidebar-close');
    if (tutup) {
        const m = document.createElement('button');
        m.type = 'button'; m.id = 'home-sidebar-mini'; m.title = 'Ciutkan jadi ikon (Ctrl+B)'; m.setAttribute('aria-label', 'Ciutkan menu');
        m.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 17l-5-5 5-5M20 17l-5-5 5-5"/></svg>';
        tutup.parentNode.insertBefore(m, tutup);
        const atur = v => { document.body.classList.toggle('hs-mini', v); tulis('mini', v); m.title = v ? 'Lebarkan menu (Ctrl+B)' : 'Ciutkan jadi ikon (Ctrl+B)'; m.setAttribute('aria-label', v ? 'Lebarkan menu' : 'Ciutkan menu'); };
        m.addEventListener('click', () => atur(!document.body.classList.contains('hs-mini')));
        if (window.innerWidth >= 1024 && baca('mini', false)) atur(true);
        // klik menu bertingkat saat mode ikon: lebarkan sidebar dulu
        nav.addEventListener('click', e => {
            if (document.body.classList.contains('hs-mini') && e.target.closest('.hs-toggle')) atur(false);
        });
        document.addEventListener('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && !e.shiftKey && e.key.toLowerCase() === 'b' && window.innerWidth >= 1024) {
                e.preventDefault(); atur(!document.body.classList.contains('hs-mini'));
            }
        });
    }
})();
</script><?php /**PATH C:\xampp\htdocs\bimba-logistik\resources\views/partials/home-sidebar.blade.php ENDPATH**/ ?>