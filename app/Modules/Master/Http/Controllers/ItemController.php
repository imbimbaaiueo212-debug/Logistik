<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Exports\ItemsExport;
use App\Modules\Master\Imports\ItemsImport;
use App\Modules\Master\Models\Category;
use App\Modules\Master\Models\Item;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/** Menu Item: data produk TANPA harga (bisa dibuat, diedit, dihapus). Harga hanya lewat Quotation. */
class ItemController extends Controller
{
    /** Daftar wadah: satu baris per Tanggal Rilis (Item dengan tanggal rilis sama = satu wadah, satu bukti). */
    public function index(Request $request)
    {
        $pakai = Item::persetujuanAktif();
        $kolom = $pakai
            ? "SUM(persetujuan = 'menunggu') AS menunggu, SUM(persetujuan = 'ditolak') AS ditolak"
            : '0 AS menunggu, 0 AS ditolak';
        $q = Item::query()->belumDiMaster()->selectRaw("DATE(COALESCE(tanggal_rilis, created_at)) AS tgl, COUNT(*) AS total, {$kolom}")->groupBy('tgl')->orderByDesc('tgl');
        $semua = $q->get();

        $tahunList = $semua->map(fn ($w) => substr((string) $w->tgl, 0, 4))->unique()->sortDesc()->values();
        $wadah = $semua->filter(function ($w) use ($request) {
            if ($request->filled('tahun') && substr((string) $w->tgl, 0, 4) !== (string) $request->input('tahun')) { return false; }
            if ($request->filled('bulan') && (int) substr((string) $w->tgl, 5, 2) !== (int) $request->input('bulan')) { return false; }
            return match ($request->input('status')) {
                'menunggu'  => (int) $w->menunggu > 0,
                'ditolak'   => (int) $w->ditolak > 0,
                'disetujui' => (int) $w->menunggu === 0 && (int) $w->ditolak === 0,
                default     => true,
            };
        })->values();

        $perPage = 20;
        $page = max(1, (int) $request->input('page', 1));
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $wadah->slice(($page - 1) * $perPage, $perPage)->values(), $wadah->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('master::items.index', ['wadah' => $paginator, 'tahunList' => $tahunList, 'buktiWadah' => Item::buktiWadah()]);
    }

    /** Isi satu wadah: semua Item dengan Tanggal Rilis tersebut + bukti satu kali. */
    public const RELASI_HARGA = ['produk.hargaBatch.supplier', 'produk.penyesuaianRows.batch', 'produk.barisBatchTerakhir.batch.supplier', 'produk.barisBeliBelumJual', 'produk.suppliers'];

    public function rilis(Request $request, string $tgl)
    {
        $perPage = in_array((int) $request->get('per_page', 50), [50, 100, 250, 500], true) ? (int) $request->get('per_page', 50) : 50;
        $q = Item::query()->belumDiMaster()->with(ItemController::RELASI_HARGA)->whereRaw('DATE(COALESCE(tanggal_rilis, created_at)) = ?', [$tgl]);
        $total = (clone $q)->count();
        abort_if($total === 0, 404, 'Wadah tidak ditemukan.');
        if ($request->filled('cari')) {
            $c = '%' . $request->cari . '%';
            $q->where(fn ($w) => $w->where('label', 'like', $c)->orWhere('name', 'like', $c)->orWhere('sku', 'like', $c));
        }
        $items = $q->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        $pending = (Item::wadahAktif() && Item::persetujuanAktif())
            ? Item::where('persetujuan', '!=', 'disetujui')->whereRaw('DATE(COALESCE(tanggal_rilis, created_at)) = ?', [$tgl])->orderBy('id')->get()
            : collect();

        return view('master::items.rilis', [
            'tgl' => $tgl, 'items' => $items, 'perPage' => $perPage, 'total' => $total,
            'pending' => $pending, 'bukti' => Item::buktiWadah()[$tgl] ?? null,
        ]);
    }

    /** Tabel lengkap semua Item (tanpa pengelompokan) dengan filter dan pencarian. */
    public function semua(Request $request)
    {
        $perPage = in_array((int) $request->get('per_page', 20), [20, 50, 100, 250, 500], true) ? (int) $request->get('per_page', 20) : 20;

        $q = Item::query()->with(ItemController::RELASI_HARGA);
        foreach (['jenis', 'kategori', 'sub_kategori'] as $k) {
            if ($request->filled($k)) { $q->where($k, $request->input($k)); }
        }
        if ($request->filled('cari')) {
            $c = '%' . $request->cari . '%';
            $q->where(fn ($w) => $w->where('label', 'like', $c)->orWhere('name', 'like', $c)->orWhere('sku', 'like', $c));
        }

        $items = $q->orderBy('id', 'desc')->paginate($perPage)->withQueryString();
        $pilihan = fn (string $kol) => Item::whereNotNull($kol)->where($kol, '!=', '')->distinct()->orderBy($kol)->pluck($kol);

        return view('master::items.semua', [
            'items' => $items, 'perPage' => $perPage,
            'jenisList' => $pilihan('jenis'), 'kategoriList' => $pilihan('kategori'), 'subKategoriList' => $pilihan('sub_kategori'),
        ]);
    }

    public function create(Request $request)
    {
        // ?supplier=ID : produk baru dibuat dari halaman supplier (supplier terkunci + usulan harga beli)
        $supplier = $request->filled('supplier') ? Supplier::find($request->input('supplier')) : null;

        $daftarSupplier = Supplier::orderBy('nama_supplier')->get(['id', 'kode_supplier', 'nama_supplier']);

        return view('master::items.form_banyak', ['opsi' => $this->opsi(), 'supplier' => $supplier, 'daftarSupplier' => $daftarSupplier]);
    }

    public function store(Request $request)
    {
        // Bisa banyak Item sekaligus (items[N][...]) dengan satu file bukti; bentuk lama (satu Item, field datar) tetap didukung
        $banyak = is_array($request->input('items'));
        $blok = $banyak ? array_values($request->input('items')) : [$request->all()];
        $pakaiPersetujuan = Item::persetujuanAktif();

        // 1) validasi SEMUA blok dulu; bila ada yang salah, tidak ada yang disimpan
        $siap = [];
        $pesanError = [];
        $labelDipakai = [];
        foreach ($blok as $i => $in) {
            $awal = $banyak ? 'Item ke-' . ($i + 1) . ': ' : '';
            try {
                $ekstra = \Illuminate\Support\Facades\Validator::make($in, [
                    'supplier_id'    => 'nullable|exists:suppliers,id',
                    'harga_supplier' => 'nullable|numeric|min:0',
                    'pengali_jual' => 'nullable|numeric|min:0.01|max:100',
                    'pembulatan_jual' => 'nullable|integer|min:0',
                    'harga_bukti' => 'nullable|numeric|min:0',
                ])->validate();
                $data = $this->data($request, null, $in);
            } catch (\Illuminate\Validation\ValidationException $e) {
                foreach (collect($e->errors())->flatten() as $m) { $pesanError[] = $awal . $m; }
                continue;
            }
            $kunci = mb_strtolower(trim((string) $data['label']));
            if (isset($labelDipakai[$kunci])) {
                $pesanError[] = $awal . 'Label "' . $data['label'] . '" sama dengan Item ke-' . $labelDipakai[$kunci] . ' di form ini.';
                continue;
            }
            $labelDipakai[$kunci] = $i + 1;
            $siap[] = [
                'data'     => $data,
                'tgl'      => ! empty($data['tanggal_rilis']) ? \Carbon\Carbon::parse($data['tanggal_rilis'])->toDateString() : now()->toDateString(),
                'supplier' => filled($ekstra['supplier_id'] ?? null) ? Supplier::find($ekstra['supplier_id']) : null,
                'harga'    => (float) ($ekstra['harga_supplier'] ?? 0),
                'bukti_harga' => filled($ekstra['harga_bukti'] ?? null) ? (float) $ekstra['harga_bukti'] : null,
                'pengali'  => (float) ($ekstra['pengali_jual'] ?? 0),
                'bulat'    => $ekstra['pembulatan_jual'] ?? null,
            ];
        }

        // 2) satu bukti: wajib bila ada Tanggal Rilis yang wadahnya belum punya bukti
        $sudahAda = Item::buktiWadah();
        $perluBukti = collect($siap)->pluck('tgl')->unique()->contains(fn ($t) => Item::wadahAktif() ? ! isset($sudahAda[$t]) : Item::buktiAktif());
        $vb = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'bukti' => [$perluBukti ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], self::PESAN_BUKTI);
        if ($vb->fails()) {
            foreach ($vb->errors()->all() as $m) { $pesanError[] = $m; }
        }
        if ($pesanError) {
            throw \Illuminate\Validation\ValidationException::withMessages(['items' => $pesanError]);
        }

        // 3) simpan semuanya dalam satu transaksi
        $dibuat = DB::transaction(function () use ($siap, $request, $pakaiPersetujuan) {
            if ($request->hasFile('bukti') && Item::wadahAktif()) {
                foreach (collect($siap)->pluck('tgl')->unique() as $t) {
                    $this->simpanBuktiWadah($t, $request->file('bukti'));
                }
            }
            $hasil = [];
            foreach ($siap as $s) {
                $data = $s['data'];
                $supplier = $s['supplier'];
                $harga = $s['harga'];
                if ($pakaiPersetujuan) {
                    // Item baru menunggu persetujuan admin; baru masuk Produk (Rekap) setelah disetujui
                    $data += [
                        'persetujuan'     => 'menunggu',
                        'supplier_id'     => $supplier?->id,
                        'harga_beli_awal' => $harga > 0 ? $harga : null,
                        'dibuat_oleh'     => \Illuminate\Support\Facades\Auth::id(),
                    ];
                    if (Item::wadahAktif()) { $data['harga_bukti'] = $s['bukti_harga']; }
                    if (Item::rumusAktif()) {
                        [$data['pengali_jual'], $data['pembulatan_jual']] = $this->rumusNormal($s['pengali'] > 0 ? $s['pengali'] : null, $s['bulat'], $data['jenis'] ?? null);
                    }
                }
                if ($request->hasFile('bukti') && ! Item::wadahAktif() && Item::buktiAktif()) {
                    $data += $this->simpanBukti($request);
                }
                $item = Item::create($data);
                // produk baru belum tampil di Master Produk (Rekap) sampai disetujui
                if ($item->product_id && \Illuminate\Support\Facades\Schema::hasColumn('products', 'belum_acc')) {
                    DB::table('products')->where('id', $item->product_id)->update(['belum_acc' => 1]);
                }
                if ($supplier) {
                    $this->daftarkanKeSupplier($item, $supplier, $harga);
                }
                $hasil[] = ['item' => $item, 'supplier' => $supplier, 'harga' => $harga];
            }

            return $hasil;
        });
        \Illuminate\Support\Facades\Cache::forget('sidebar_lencana_v2');

        // beberapa Item sekaligus
        if (count($dibuat) > 1) {
            $nama = collect($dibuat)->map(fn ($d) => '<b>' . e($d['item']->name) . '</b>')->implode(', ');
            $pesan = count($dibuat) . ' Item dibuat' . ($pakaiPersetujuan ? ' dan dikirim untuk persetujuan admin' : '') . ': ' . $nama . '.';
            $supplierTunggal = collect($dibuat)->pluck('supplier.id')->unique();
            if ($request->boolean('dari_supplier') && $supplierTunggal->count() === 1 && $supplierTunggal->first()) {
                return redirect()->route('supplier-product.index', ['supplier' => $supplierTunggal->first()])->with('success', $pesan);
            }

            return redirect()->to($this->tujuanKembali($request))->with('success', $pesan);
        }

        // satu Item
        $item = $dibuat[0]['item'];
        $supplier = $dibuat[0]['supplier'];
        $harga = $dibuat[0]['harga'];

        if ($pakaiPersetujuan) {
            $pesan = 'Item <b>' . e($item->name) . '</b> dibuat dan dikirim untuk persetujuan admin'
                . ($supplier ? ', serta didaftarkan ke ' . e($supplier->nama_supplier) : '')
                . '. Setelah disetujui, produk masuk ke Rekap Produk Master.';

            return ($supplier && $request->boolean('dari_supplier'))
                ? redirect()->route('supplier-product.index', ['supplier' => $supplier->id])->with('success', $pesan)
                : redirect()->to($this->tujuanKembali($request))->with('success', $pesan);
        }

        // (kolom persetujuan belum ada di database: perilaku lama)
        if ($supplier && $request->boolean('dari_supplier')) {
            $info = $harga > 0
                ? ' dengan harga supplier Rp ' . number_format($harga, 0, ',', '.') . '. Harga Beli resmi dan harga jual tetap diajukan lewat Quotation.'
                : '. Produk belum punya harga: ajukan harga lewat Quotation.';

            return redirect()->route('supplier-product.index', ['supplier' => $supplier->id])
                ->with('success', 'Produk <b>' . e($item->name) . '</b> dibuat dan didaftarkan ke ' . e($supplier->nama_supplier) . $info);
        }

        return redirect()->to($this->tujuanKembali($request))
            ->with('success', 'Item berhasil ditambahkan.')
            ->with('item_baru', $item->label);
    }

    public function edit(Request $request, Item $item)
    {
        // ?supplier=ID : dibuka dari halaman supplier (supplier terkunci, Batal/simpan kembali ke halaman supplier)
        $supplier = $request->filled('supplier') ? Supplier::find($request->input('supplier')) : null;
        $daftarSupplier = Supplier::orderBy('nama_supplier')->get(['id', 'kode_supplier', 'nama_supplier']);

        return view('master::items.form', ['item' => $item, 'opsi' => $this->opsi(), 'supplier' => $supplier, 'daftarSupplier' => $daftarSupplier]);
    }

    public function update(Request $request, Item $item)
    {
        // Item yang belum disetujui wajib punya bukti: kalau belum ada, harus diunggah sekarang
        $wajibBukti = Item::persetujuanAktif() && in_array($item->persetujuan, ['menunggu', 'ditolak'], true) && $this->wajibBukti($request, $item);
        $request->validate([
            'supplier_id'    => 'nullable|exists:suppliers,id',
            'harga_supplier' => 'nullable|numeric|min:0',
            'pengali_jual' => 'nullable|numeric|min:0.01|max:100',
            'pembulatan_jual' => 'nullable|integer|min:0',
            'harga_bukti' => 'nullable|numeric|min:0',
            'bukti'          => [$wajibBukti ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], self::PESAN_BUKTI);
        if ($request->hasFile('bukti')) {
            if (Item::wadahAktif()) {
                $this->simpanBuktiWadah($this->tanggalDariRequest($request, $item), $request->file('bukti'));
            } elseif (Item::buktiAktif()) {
                $lama = $item->bukti_path;
                DB::table('items')->where('id', $item->id)->update($this->simpanBukti($request));
                if ($lama) { \Illuminate\Support\Facades\Storage::delete($lama); }
            }
        }
        $diajukanUlang = false;
        DB::transaction(function () use ($request, $item, &$diajukanUlang) {
            $item->update($this->data($request, $item));
            // Item yang belum disetujui masih boleh diubah supplier dan harga belinya; yang ditolak diajukan ulang
            if (Item::persetujuanAktif() && in_array($item->persetujuan, ['menunggu', 'ditolak'], true)) {
                $supplierBaru = $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null;
                $harga = (float) ($request->input('harga_supplier') ?: 0);
                $lama = $item->supplier_id ? (int) $item->supplier_id : null;

                if ($lama && $lama !== $supplierBaru && $item->product_id) {
                    DB::table('product_supplier')->where('supplier_id', $lama)->where('product_id', $item->product_id)->delete();
                }
                if ($supplierBaru && $item->product_id) {
                    Supplier::findOrFail($supplierBaru)->products()->syncWithoutDetaching([$item->product_id => ['price' => $harga]]);
                    DB::table('product_supplier')->where('supplier_id', $supplierBaru)->where('product_id', $item->product_id)->update(['price' => $harga]);
                }
                $ubah = ['supplier_id' => $supplierBaru, 'harga_beli_awal' => $harga > 0 ? $harga : null];
                if (Item::wadahAktif()) { $ubah['harga_bukti'] = $request->filled('harga_bukti') ? (float) $request->input('harga_bukti') : null; }
                if (Item::rumusAktif()) {
                    [$ubah['pengali_jual'], $ubah['pembulatan_jual']] = $this->rumusNormal((float) $request->input('pengali_jual') > 0 ? (float) $request->input('pengali_jual') : null, $request->input('pembulatan_jual'), $item->jenis);
                }
                if ($item->persetujuan === 'ditolak') {
                    $ubah += ['persetujuan' => 'menunggu', 'catatan_persetujuan' => null, 'diputuskan_oleh' => null, 'diputuskan_pada' => null];
                    $diajukanUlang = true;
                }
                DB::table('items')->where('id', $item->id)->update($ubah);
            }
        });
        \Illuminate\Support\Facades\Cache::forget('sidebar_lencana_v2');
        if ($diajukanUlang) {
            return redirect()->to($this->tujuanKembali($request))->with('success', 'Item diperbarui dan diajukan ulang untuk persetujuan admin.');
        }

        if ($request->boolean('dari_supplier') && $request->filled('supplier_id')) {
            return redirect()->route('supplier-product.index', ['supplier' => (int) $request->input('supplier_id')])
                ->with('success', 'Produk <b>' . e($item->name) . '</b> berhasil diperbarui.');
        }

        return redirect()->to($this->tujuanKembali($request))->with('success', 'Item berhasil diperbarui.');
    }

    /** Setelah simpan, kembali ke halaman Item asal (index / wadah / semua). Hanya alamat /items yang diterima. */
    private function tujuanKembali(Request $request): string
    {
        $k = (string) $request->input('kembali');
        $path = parse_url($k, PHP_URL_PATH) ?: '';
        $host = parse_url($k, PHP_URL_HOST);
        if ($k !== '' && (! $host || $host === $request->getHost())
            && preg_match('#^/items(/rilis/[\d-]+|/semua)?/?$#', $path)) {
            return $path . (($q = parse_url($k, PHP_URL_QUERY)) ? '?' . $q : '');
        }

        return route('items.index');
    }

    private const PESAN_BUKTI = [
        'bukti.required' => 'Bukti wajib diupload (PDF/JPG/PNG), misalnya daftar harga beli yang sudah ditandatangani.',
        'bukti.mimes'    => 'Bukti harus berupa PDF, JPG, atau PNG.',
        'bukti.max'      => 'Ukuran bukti maksimal 5 MB.',
        'bukti.uploaded' => 'Bukti gagal diupload (mungkin lebih dari batas server). Coba file yang lebih kecil.',
    ];

    /** Simpan file bukti di storage privat (tidak bisa dibuka lewat URL publik; dibuka lewat route items.bukti yang butuh login). */
    private function simpanBukti(Request $request): array
    {
        $f = $request->file('bukti');

        return ['bukti_path' => $f->store('bukti-item'), 'bukti_nama' => mb_substr($f->getClientOriginalName(), 0, 250)];
    }

    /** Tanggal wadah dari form (Tanggal Rilis); kosong: tanggal Item / hari ini. */
    private function tanggalDariRequest(Request $request, ?Item $item = null): string
    {
        if ($request->filled('tanggal_rilis')) {
            try { return \Carbon\Carbon::parse($request->input('tanggal_rilis'))->toDateString(); } catch (\Throwable $e) { /* pakai cadangan */ }
        }

        return $item ? $item->tanggal_wadah : now()->toDateString();
    }

    /** Bukti wajib diupload? Ya bila wadah (Tanggal Rilis) Item ini belum punya bukti. */
    private function wajibBukti(Request $request, ?Item $item): bool
    {
        if (Item::wadahAktif()) {
            return ! isset(Item::buktiWadah()[$this->tanggalDariRequest($request, $item)]);
        }

        return Item::buktiAktif() && ! ($item && $item->bukti_path);
    }

    /** Simpan/ganti bukti satu wadah (Tanggal Rilis). Berlaku untuk semua Item di wadah itu. */
    private function simpanBuktiWadah(string $tgl, \Illuminate\Http\UploadedFile $f): void
    {
        $lama = DB::table('item_bukti')->where('tanggal', $tgl)->value('bukti_path');
        $path = $f->store('bukti-item');
        DB::table('item_bukti')->updateOrInsert(['tanggal' => $tgl], [
            'bukti_path' => $path, 'bukti_nama' => mb_substr($f->getClientOriginalName(), 0, 250),
            'diunggah_oleh' => \Illuminate\Support\Facades\Auth::id(), 'updated_at' => now(),
        ]);
        DB::table('item_bukti')->where('tanggal', $tgl)->whereNull('created_at')->update(['created_at' => now()]);
        if ($lama && $lama !== $path) { \Illuminate\Support\Facades\Storage::delete($lama); }
    }

    /** Dari kepala wadah (halaman Data Item): upload/ganti bukti satu kali + isi harga menurut bukti per Item. */
    public function wadahSimpan(Request $request, string $tgl)
    {
        abort_unless(Item::wadahAktif(), 404, 'Tabel wadah belum ada. Jalankan SQL 8-wadah-bukti dulu.');
        $request->validate([
            'bukti'         => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'harga_bukti'   => ['nullable', 'array'],
            'harga_bukti.*' => ['nullable', 'numeric', 'min:0'],
        ], self::PESAN_BUKTI);

        DB::transaction(function () use ($request, $tgl) {
            if ($request->hasFile('bukti')) {
                $this->simpanBuktiWadah($tgl, $request->file('bukti'));
            }
            $ids = Item::where('persetujuan', '!=', 'disetujui')->get()->filter(fn (Item $i) => $i->tanggal_wadah === $tgl)->pluck('id')->all();
            foreach ((array) $request->input('harga_bukti', []) as $id => $harga) {
                if (in_array((int) $id, $ids, true)) {
                    DB::table('items')->where('id', (int) $id)->update(['harga_bukti' => ($harga === null || $harga === '') ? null : (float) $harga]);
                }
            }
        });

        return redirect()->route('items.rilis', $tgl)->with('success', 'Bukti dan harga di bukti untuk wadah ' . \Carbon\Carbon::parse($tgl)->format('d/m/Y') . ' disimpan.');
    }

    /** Buka bukti satu wadah (khusus yang sudah login). */
    public function wadahBukti(string $tgl)
    {
        $w = DB::table('item_bukti')->where('tanggal', $tgl)->first();
        abort_unless($w && $w->bukti_path && \Illuminate\Support\Facades\Storage::exists($w->bukti_path), 404, 'Bukti tidak ditemukan.');

        return \Illuminate\Support\Facades\Storage::response($w->bukti_path, $w->bukti_nama ?: basename($w->bukti_path));
    }

    /** Buka bukti sebuah Item: bukti wadah (Tanggal Rilis) bila ada, selain itu bukti lama per Item. */
    private function hargaJson(Item $item): array
    {
        if (! $item->belumDisetujui()) { return []; }
        $h = $item->hargaTampil();
        $n = fn ($x) => $x === null ? '' : (floor($x) == $x ? (int) $x : round($x, 2));

        return ['logistik_satuan' => $n($h['logistik']), 'jual_satuan' => $n($h['rounded']), 'jual_paket' => $n($h['paket'])];
    }

    /** Pengali / pembulatan yang sama dengan bawaan disimpan kosong (null), supaya Item tetap mengikuti bawaan. */
    private function rumusNormal(?float $pengali, $bulat, ?string $jenis): array
    {
        $bawaan = Product::pengaliJual($jenis);
        $p = ($pengali && abs($pengali - $bawaan) > 0.00005) ? $pengali : null;
        $b = (filled($bulat) && (int) $bulat !== 1000) ? (int) $bulat : null;

        return [$p, $b];
    }

    /** Edit cepat dari tabel Item: Berat Satuan, Isi (supplier), Isi Jual, Satuan Jual. Harga TIDAK bisa diubah di sini. */
    public function inline(Request $request, Item $item)
    {
        $kolom = $request->validate([
            'kolom' => 'required|in:berat_satuan,isi,isi_jual,satuan_jual,harga_beli_awal,berat_paket,logistik_satuan,jual_satuan,jual_paket,moq',
            'nilai' => 'nullable|string|max:100',
        ]);
        $k = $kolom['kolom'];
        $v = trim((string) ($kolom['nilai'] ?? ''));
        $v = str_replace(',', '.', $v);

        if ($k === 'moq') {
            // MOQ dari supplier: per produk per supplier (kosong = hapus)
            if (! \App\Modules\Master\Models\ProductMoq::tersedia()) { return response()->json(['pesan' => 'Jalankan dulu file SQL 43-moq-supplier.sql di phpMyAdmin.'], 422); }
            $sup = $item->moqSupplierId();
            if (! $item->product_id || ! $sup) { return response()->json(['pesan' => 'Supplier item ini belum jelas (belum ada atau lebih dari satu). Atur lewat Produk Supplier atau import MOQ.'], 422); }
            $kunci = ['product_id' => $item->product_id, 'supplier_id' => $sup];
            if ($v === '') {
                \App\Modules\Master\Models\ProductMoq::where($kunci)->delete();
            } elseif (! ctype_digit($v) || (int) $v < 1) {
                return response()->json(['pesan' => 'MOQ harus bilangan bulat minimal 1.'], 422);
            } else {
                \App\Modules\Master\Models\ProductMoq::updateOrCreate($kunci, ['moq' => (int) $v]);
            }

            return response()->json(['ok' => true]);
        }

        if (in_array($k, ['logistik_satuan', 'jual_satuan', 'jual_paket'], true)) {
            if (! $item->belumDisetujui()) { return response()->json(['pesan' => 'Harga Item yang sudah disetujui diubah lewat Quotation Beli / Jual.'], 422); }
            if (! Item::usulanAktif()) { return response()->json(['pesan' => 'Jalankan dulu file SQL 10-harga-usulan.sql di phpMyAdmin.'], 422); }
            if ($v === '') {
                $item->harga_jual_usulan = null;   // kosong = kembali ke rumus
            } elseif (! is_numeric($v) || $v < 0) {
                return response()->json(['pesan' => 'Harga harus angka.'], 422);
            } else {
                $isiHarga = max(1, (int) ($item->isi_jual ?: ($item->isi ?: 1)));
                $item->harga_jual_usulan = $k === 'jual_paket' ? $v : round($v * $isiHarga, 2);
            }
        } elseif ($k === 'berat_paket') {
            if ($v !== '' && (! is_numeric($v) || $v < 0)) { return response()->json(['pesan' => 'Berat harus angka.'], 422); }
            $item->berat_paket = $v === '' ? null : $v;
        } elseif ($k === 'harga_beli_awal') {
            if (($item->persetujuan ?? 'disetujui') === 'disetujui') { return response()->json(['pesan' => 'Harga Item yang sudah disetujui diubah lewat Quotation Beli.'], 422); }
            if ($v === '') { $item->harga_beli_awal = null; }
            elseif (! is_numeric($v) || $v < 0) { return response()->json(['pesan' => 'Harga harus angka.'], 422); }
            else { $item->harga_beli_awal = $v; }
        } elseif ($k === 'berat_satuan') {
            if ($v !== '' && (! is_numeric($v) || $v < 0)) { return response()->json(['pesan' => 'Berat harus angka.'], 422); }
            $item->berat_satuan = $v === '' ? null : $v;
        } elseif ($k === 'isi' || $k === 'isi_jual') {
            if ($v === '' || ! ctype_digit($v) || (int) $v < 1) { return response()->json(['pesan' => 'Isi harus bilangan bulat minimal 1.'], 422); }
            $item->{$k} = (int) $v;
        } else {
            $item->satuan_jual = $v === '' ? null : $v;
        }

        $isiPaket = $item->isi_jual ?: $item->isi;
        if (blank($item->satuan_jual)) {
            $item->satuan_jual = ((int) $isiPaket) > 1 ? 'Paket' : (filled($item->satuan) ? $item->satuan : 'Satuan');
        }
        if ($k !== 'berat_paket' && ! in_array($k, ['logistik_satuan', 'jual_satuan', 'jual_paket', 'harga_beli_awal'], true)) {
            $item->berat_paket = (! empty($item->berat_satuan) && ! empty($isiPaket)) ? round($item->berat_satuan * $isiPaket, 4) : null;
        }
        $item->save(); // ItemSync mencerminkan ke Rekap; harga tidak disentuh

        $fmt = fn ($n) => $n === null ? '' : rtrim(rtrim(number_format((float) $n, 4, ',', '.'), '0'), ',');

        return response()->json([
            'ok' => true,
            'berat_satuan' => $fmt($item->berat_satuan), 'berat_paket' => $fmt($item->berat_paket),
            'harga_beli_awal' => $item->harga_beli_awal !== null ? (int) round($item->harga_beli_awal) : '', 'harga' => $this->hargaJson($item), 'isi' => $item->isi, 'isi_jual' => $item->isi_jual, 'satuan_jual' => $item->satuan_jual,
        ]);
    }

    public function bukti(Item $item)
    {
        $w = Item::wadahAktif() ? (Item::buktiWadah()[$item->tanggal_wadah] ?? null) : null;
        $path = $w['path'] ?? $item->bukti_path;
        $nama = $w['nama'] ?? $item->bukti_nama;
        abort_unless($path && \Illuminate\Support\Facades\Storage::exists($path), 404, 'Bukti tidak ditemukan.');

        return \Illuminate\Support\Facades\Storage::response($path, $nama ?: basename($path));
    }

    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Item dihapus. Produknya hilang dari Master Produk (Rekap), riwayat harga dan order tetap tersimpan.');
    }

    public function export()
    {
        return Excel::download(new ItemsExport, 'item.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:20480']);
        @set_time_limit(300);
        @ini_set('memory_limit', '768M');

        $imp = new ItemsImport();
        try {
            $imp->jalankan($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Import gagal: ' . $e->getMessage());
        }

        $pesan = "Import selesai: {$imp->dibuat} item baru, {$imp->diperbarui} diperbarui, {$imp->dilewati} dilewati.";
        if ($imp->catatan) { $pesan .= ' ' . implode('; ', $imp->catatan); }

        return back()->with('success', $pesan);
    }

    /** Produk baru didaftarkan ke supplier. Harga supplier opsional (0 = ikut Harga Beli dari Quotation); Harga Beli resmi tetap lewat Quotation. */
    private function daftarkanKeSupplier(Item $item, Supplier $supplier, float $harga = 0): void
    {
        $produk = Product::findOrFail($item->product_id);

        // relasi supplier - produk (harga khusus 0 = ikut Harga Beli produk dari Quotation)
        $supplier->products()->syncWithoutDetaching([$produk->id => ['price' => $harga]]);
    }

    /** Kolom wajib. Item baru: wajib diisi. Item lama: wajib hanya bila nilainya sebelumnya sudah ada (data lama yang kosong tetap bisa disimpan). */
    private function wajib(?Item $item, string $kolom): string
    {
        return (! $item || filled($item->{$kolom})) ? 'required' : 'nullable';
    }

    /** Pilihan dropdown (Jenis, Kategori, Sub Kategori, Satuan) diambil dari Rekap; tetap bisa diketik manual. */
    private function opsi(): array
    {
        $hasil = [];
        foreach (['jenis', 'kategori', 'sub_kategori', 'satuan'] as $k) {
            $hasil[$k] = Product::rekap()->whereNotNull($k)->where($k, '!=', '')->distinct()->orderBy($k)->pluck($k);
        }

        $hasil['role'] = Product::rekap()->whereNotNull('role')->where('role', '!=', '')->distinct()->pluck('role')
            ->merge(['jual', 'tidak_dijual', 'stock'])->unique()->sort()->values();
        // Satuan Jual: semua satuan yang ada di Rekap (supplier maupun jual) + Satuan & Paket
        $hasil['satuan_jual'] = Product::rekap()->whereNotNull('satuan_jual')->where('satuan_jual', '!=', '')->distinct()->pluck('satuan_jual')
            ->merge($hasil['satuan'])->merge(['Satuan', 'Paket'])
            ->unique(fn ($v) => mb_strtolower(trim($v)))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return $hasil;
    }

    /** Validasi + olah data form (harga sengaja tidak ada di sini). */
    private function data(Request $request, ?Item $item, ?array $input = null): array
    {
        $input ??= $request->all();
        $d = \Illuminate\Support\Facades\Validator::make($input, [
            'name'          => 'required|string|max:255',
            // keunikan hanya diperiksa bila label BARU/diganti (label lama yang kebetulan duplikat tetap bisa disimpan)
            'label'         => array_filter([$item ? 'nullable' : 'required', 'string', 'max:100',
                ($item && strcasecmp(trim((string) ($input['label'] ?? '')), trim((string) $item->label)) === 0) ? null : Rule::unique('items', 'label')->ignore($item?->id)]),
            'sku'           => [$this->wajib($item, 'sku'), 'string', 'max:100'],
            'jenis'         => [$this->wajib($item, 'jenis'), 'string', 'max:255'],
            'kategori'      => [$this->wajib($item, 'kategori'), 'string', 'max:255'],
            'sub_kategori'  => [$this->wajib($item, 'sub_kategori'), 'string', 'max:255'],
            'satuan'        => [$this->wajib($item, 'satuan'), 'string', 'max:100'],
            'berat_satuan'  => 'nullable|numeric|min:0',
            'isi'           => [$this->wajib($item, 'isi'), 'integer', 'min:1'],
            'satuan_jual'   => 'nullable|string|max:100',
            'isi_jual'      => [$this->wajib($item, 'isi_jual'), 'integer', 'min:1'],
            'status'        => 'nullable|string|max:100',
            'tanggal_rilis' => [$this->wajib($item, 'tanggal_rilis'), 'date'],
            'hal'           => 'nullable|integer|min:1',
            'lembar'        => 'nullable|integer|min:1',
            'kertas'        => 'nullable|string|max:100',
            'ukuran'        => 'nullable|string|max:50',
        ])->validate();

        if (! Item::ukuranAktif()) {
            unset($d['ukuran']); // SQL kolom baru belum dijalankan
        }

        $d['kategori_id'] = filled($d['kategori'] ?? null) ? Category::where('nama', $d['kategori'])->value('id') : null;
        $isiPaket = $d['isi_jual'] ?? $d['isi'] ?? null;
        if (blank($d['satuan_jual'] ?? null)) {
            $d['satuan_jual'] = ((int) $isiPaket) > 1 ? 'Paket' : (filled($d['satuan'] ?? null) ? $d['satuan'] : 'Satuan'); // kosong = otomatis (Isi 1 mengikuti satuan supplier)
        }
        $d['berat_paket'] = (! empty($d['berat_satuan']) && ! empty($isiPaket)) ? round($d['berat_satuan'] * $isiPaket, 4) : null;
        return $d;
    }
}
