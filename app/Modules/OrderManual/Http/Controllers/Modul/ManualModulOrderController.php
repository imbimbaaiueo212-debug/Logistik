<?php

namespace App\Modules\OrderManual\Http\Controllers\Modul;

use App\Http\Controllers\Controller;
use App\Modules\OrderManual\Models\ManualModulOrder;
use App\Modules\Master\Models\UnitNamaMismatch;
use App\Modules\Master\Models\Product;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class ManualModulOrderController extends Controller
{

    /** Hub: OPS2 / DLC / Pasif / Manual */
    public function index()
    {
        return view('ordermanual::order-manual.modul-index');
    }

    /** List Manual Pemesanan Modul */
    public function manual(Request $request)
    {
        $query = ManualModulOrder::query();

        // Filter mengikuti kolom tabel: ID Manual, ID Pesan, Nama Unit, Cabang, SKU/Label, Status Bayar,
        // Status biMBAShop, Status, Payment Channel, Order Date.
        if ($request->filled('manual_id')) {
            // kolom "ID Manual" = MM-20261210-0001 (sama dengan halaman Order Pasif); order lama tanpa itu tampil MM-{id 5 digit}
            $t = trim((string) $request->manual_id);
            $query->where(function ($w) use ($t) {
                $w->where('manual_id', 'like', '%' . $t . '%');
                $angka = ltrim(preg_replace('/\D/', '', $t), '0');
                if ($angka !== '' && strlen($angka) <= 6 && preg_match('/^(MM-?)?\d+$/i', $t)) {
                    $w->orWhere('id', (int) $angka);
                }
            });
        }
        if ($request->filled('order_id')) {
            $query->where('order_id', 'like', '%' . trim($request->order_id) . '%');
        }
        if ($request->filled('customer_name')) {
            $query->where('customer_name', 'like', '%' . trim($request->customer_name) . '%');
        }
        if ($request->filled('billing_last_name')) {
            $cab = trim((string) $request->billing_last_name);
            $query->where(function ($w) use ($cab) {
                $w->where('billing_last_name', 'like', '%' . $cab . '%')
                  ->orWhere('billing_last_name', 'like', '%' . ltrim($cab, '0') . '%');
            });
        }
        if ($request->filled('product_sku')) {
            // tabel menampilkan label + JKTP untuk order pasif (B1BJKTP); yang disimpan hanya label (B1B)
            $sku = preg_replace('/JKTP$/i', '', trim((string) $request->product_sku));
            $query->where('product_sku', 'like', '%' . $sku . '%');
        }
        if ($request->input('jenis_order') === 'pasif') {
            $query->whereNotNull('jenis_pasif');
        } elseif ($request->input('jenis_order') === 'aktif') {
            $query->whereNull('jenis_pasif');
        }
        if ($request->filled('grup')) {
            $query->where('grup', $request->grup);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('pic')) {
            $query->where('pic', $request->pic);
        }
        if ($request->filled('status_bayar')) {
            $query->where('status_bayar', $request->status_bayar);
        }
        if ($request->filled('status_bimbashop')) {
            $query->where('status_bimbashop', $request->status_bimbashop);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }

        $perPage = in_array((int) $request->get('per_page', 25), [10, 25, 50, 100, 200, 500])
            ? (int) $request->get('per_page', 25)
            : 25;

        $manualOrders = $query
            ->orderBy('order_date', 'asc')
            ->paginate($perPage)
            ->appends($request->query());

        // Qty di tabel = jumlah SET. Paket = Set / Isi (isi biMBA Shop di Produk Master / Rekap Produk).
        $ids    = $manualOrders->pluck('product_id')->filter()->unique()->values()->all();
        $labels = $manualOrders->filter(fn ($o) => empty($o->product_id) && trim((string) $o->product_sku) !== '')
            ->pluck('product_sku')->map(fn ($v) => trim((string) $v))->unique()->values()->all();
        $produk = \App\Modules\Master\Models\Product::query()
            ->where(function ($q) use ($ids, $labels) {
                if ($ids) {
                    $q->whereIn('id', $ids);
                }
                if ($labels) {
                    $q->orWhereIn('label', $labels)->orWhereIn('sku', $labels);
                }
            })->get(['id', 'label', 'sku', 'isi']);
        $isiById    = $produk->pluck('isi', 'id');
        $isiByLabel = [];
        foreach ($produk as $p) {
            foreach ([$p->label, $p->sku] as $k) {
                $k = strtoupper(trim((string) $k));
                if ($k !== '' && ! isset($isiByLabel[$k])) {
                    $isiByLabel[$k] = $p->isi;
                }
            }
        }
        foreach ($manualOrders as $o) {
            $isi = ! empty($o->product_id) ? ($isiById[$o->product_id] ?? null) : null;
            $isi ??= $isiByLabel[strtoupper(trim((string) $o->product_sku))] ?? null;
            $isi = (int) $isi > 0 ? (int) $isi : null;
            $o->setAttribute('isi_produk', $isi);
            $o->setAttribute('paket_hitung', $isi ? ((int) $o->qty) / $isi : null);
        }

        $grups = ManualModulOrder::select('grup')
            ->whereNotNull('grup')
            ->where('grup', '!=', '')
            ->distinct()
            ->orderBy('grup')
            ->pluck('grup');

        // Pilihan dropdown diambil dari isi tabel, jadi hanya nilai yang benar-benar ada.
        $opsi = fn (string $kolom) => ManualModulOrder::query()
            ->whereNotNull($kolom)->where($kolom, '!=', '')
            ->distinct()->orderBy($kolom)->pluck($kolom);
        $statusList      = $opsi('status');
        $statusBayarList = $opsi('status_bayar');
        $statusBimbaList = $opsi('status_bimbashop');
        $paymentList     = $opsi('payment_method');
        $picList         = \Illuminate\Support\Facades\Schema::hasColumn('manual_modul_orders', 'pic') ? $opsi('pic') : collect();

        $mismatchMap = UnitNamaMismatch::where('is_resolved', false)
            ->get()
            ->keyBy(fn ($m) => trim((string) $m->no_cab))
            ->map(fn ($m) => [
                'nama_excel'  => $m->nama_excel,
                'nama_master' => $m->nama_master,
            ])
            ->all();

        return view('ordermanual::order-manual.modul.manual-index', compact(
            'manualOrders',
            'grups',
            'mismatchMap',
            'statusList',
            'statusBayarList',
            'statusBimbaList',
            'paymentList',
            'picList'
        ));
    }

    /**
     * Simpan PIC dari kotak isian di tabel (otomatis saat kotak ditinggalkan).
     * PIC hanya bisa diisi SEKALI: bila sudah ada isinya, permintaan ditolak dan tidak ada jalur ubah.
     */
    public function simpanPic(Request $request, $id)
    {
        $nama = trim(preg_replace('/\s+/', ' ', (string) $request->input('pic')));
        if ($nama === '' || mb_strlen($nama) > 100) {
            return response()->json(['ok' => false, 'pesan' => 'Nama PIC wajib diisi (maksimal 100 huruf).'], 422);
        }
        if (! Schema::hasColumn('manual_modul_orders', 'pic')) {
            return response()->json(['ok' => false, 'pesan' => 'Kolom PIC belum ada. Jalankan php artisan migrate.'], 500);
        }

        $order = ManualModulOrder::findOrFail($id);

        // atomik: hanya berhasil bila PIC masih kosong
        $berhasil = ManualModulOrder::where('id', $order->id)
            ->where(function ($q) {
                $q->whereNull('pic')->orWhere('pic', '');
            })
            ->update(['pic' => $nama]);

        if (! $berhasil) {
            return response()->json([
                'ok'    => false,
                'pesan' => 'PIC sudah terisi dan tidak bisa diubah.',
                'pic'   => (string) ManualModulOrder::where('id', $order->id)->value('pic'),
            ], 409);
        }

        return response()->json(['ok' => true, 'pic' => $nama]);
    }

    /** Tandai SKU/Label sudah dicopy. Hanya bisa menambah tanda; tanda tidak pernah dihapus/diubah. */
    /**
     * Isi / ganti ID Pesanan (biMBA Shop) satu order, TERMASUK yang sudah diproses (PL sudah keluar).
     * Berlaku untuk semua baris dengan ID Manual yang sama, lalu disalurkan ke Rekap Aktual, Picking, QC, Packing.
     */
    public function simpanIdPesan(Request $request, $id)
    {
        $idShop = trim((string) $request->input('order_id'));
        if ($idShop === '' || mb_strlen($idShop) > 100) {
            return back()->with('error', 'ID Pesanan wajib diisi (maksimal 100 karakter).');
        }

        $order = ManualModulOrder::findOrFail($id);
        $baris = $order->manual_id
            ? ManualModulOrder::where('manual_id', $order->manual_id)->get()
            : collect([$order]);

        $dipakai = ManualModulOrder::where('order_id', $idShop)->whereNotIn('id', $baris->pluck('id'))->first();
        if ($dipakai) {
            return back()->with('error', 'ID Pesanan ' . e($idShop) . ' sudah dipakai order lain (' . e($dipakai->manual_id ?: ('MM-' . str_pad($dipakai->id, 5, '0', STR_PAD_LEFT))) . ').');
        }

        DB::transaction(function () use ($baris, $idShop) {
            ManualModulOrder::whereIn('id', $baris->pluck('id'))->update([
                'order_id' => $idShop,
                'catatan'  => DB::raw("CONCAT(COALESCE(catatan,''), '\n[ID PESANAN DIISI] " . now()->format('d/m/Y H:i') . "')"),
            ]);
            \App\Modules\OrderManual\Services\PropagasiIdPesan::terapkan($baris->pluck('id')->all(), $idShop);
        });

        return back()->with('success', 'ID Pesanan <b>' . e($idShop) . '</b> disimpan untuk ' . $baris->count() . ' baris.');
    }

    public function tandaiSkuDicopy($id)
    {
        if (! Schema::hasColumn('manual_modul_orders', 'sku_dicopy_at')) {
            return response()->json(['ok' => false, 'pesan' => 'Kolom belum ada. Jalankan php artisan migrate.'], 500);
        }

        ManualModulOrder::findOrFail($id);
        ManualModulOrder::where('id', $id)->whereNull('sku_dicopy_at')->update(['sku_dicopy_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function manualCreate()
    {
        $customers = \App\Modules\Master\Models\UserExportBimbaShop::query()
            ->select([
                'ID',
                'user_login',
                'user_email',
                'display_name',
                'first_name',
                'last_name',
                'billing_first_name',
                'billing_last_name',
                'billing_company',
                'billing_address_1',
                'billing_address_2',
                'billing_city',
                'billing_postcode',
                'billing_state',
                'billing_country',
                'billing_phone',
                'billing_email',
            ])
            ->orderBy('display_name')
            ->get();

        return view('ordermanual::order-manual.modul.manual-create', compact('customers'));
    }

    /**
     * Autocomplete produk untuk form create.
     * SKU yang dikembalikan = products.label (fallback sku, lalu kode).
     */
    public function searchProducts(Request $request)
{
    $q = trim((string) $request->get('q', ''));

    $query = Product::query()->select([
        'id',
        'sku',
        'label',
        'name',
        'kode',
        'jenis',
        'kategori',
        'berat_paket',
        'harga_jual',   // pastikan kolom ini ada
        // 'harga',     // fallback kalau nama kolom berbeda
    ]);

    if ($q !== '') {
        $query->where(function ($w) use ($q) {
            $w->where('label', 'like', "%{$q}%")
              ->orWhere('sku', 'like', "%{$q}%")
              ->orWhere('name', 'like', "%{$q}%")
              ->orWhere('kode', 'like', "%{$q}%");
        });
    }

    $products = $query->orderBy('name')->limit(40)->get();

    $results = $products->map(function (Product $p) {
        $sku = trim((string) ($p->label ?: $p->sku ?: $p->kode ?: ''));

        if ($sku === '') {
            return null;
        }

        return [
            'id'         => $sku,
            'text'       => $sku . ' — ' . ($p->name ?? ''),
            'product_id' => $p->id,
            'sku'        => $sku,
            'name'       => $p->name ?? '',
            'jenis'      => $p->jenis ?? '',
            'kategori'   => $p->kategori ?? '',
            'harga_jual' => (float) ($p->harga_jual ?? $p->harga ?? 0),
            'berat'      => (float) ($p->berat_paket ?? 0),
        ];
    })
    ->filter()
    ->values();

    return response()->json(['results' => $results]);
}

    public function manualStore(Request $request)
    {
        if ($request->filled('order_date_date')) {
            $time = $request->input('order_date_time') ?: '00:00';
            if (strlen($time) === 5) {
                $time .= ':00';
            }
            $request->merge([
                'order_date' => $request->order_date_date . ' ' . $time,
            ]);
        }

        if (!$request->filled('customer_name')) {
            $request->merge([
                'customer_name' => trim(
                    $request->billing_company
                    ?: $request->billing_first_name
                    ?: ''
                ),
            ]);
        }

        $request->validate([
            'customer_name'         => 'required|string|max:150',
            'order_id'              => 'nullable|string|max:100',
            'order_date'            => 'nullable|date',
            'billing_last_name'     => 'nullable|string|max:50',
            'billing_first_name'    => 'nullable|string|max:100',
            'grup'                  => 'nullable|string|max:10',
            'status'                => 'nullable|string|max:50',
            'status_kirim'          => 'nullable|string|max:50',
            'ekspedisi'             => 'nullable|string|max:100',
            'service_pengiriman'    => 'nullable|string|max:50',
            'shipping_address_1'    => 'nullable|string',
            'shipping_address_2'    => 'nullable|string',
            'shipping_city'         => 'nullable|string|max:100',
            'phone'                 => 'nullable|string|max:30',
            'catatan'               => 'nullable|string',
            'order_weight'          => 'nullable|numeric',
            'jenis_order'           => 'required|in:pasif,aktif',
            'items'                 => 'required|array|min:1',
            'items.*.product_id'    => 'nullable|integer',
            'items.*.product_name'  => 'required|string|max:255',
            'items.*.product_sku'   => 'nullable|string|max:100',
            'items.*.qty'           => 'required|integer|min:1',
        ], [
            'customer_name.required'        => 'Customer / nama unit wajib diisi. Pilih dari dropdown Customer.',
            'jenis_order.required'          => 'Pilih Jenis Order: Pasif atau Aktif.',
            'items.required'                => 'Minimal harus ada 1 item/SKU.',
            'items.*.product_name.required' => 'Nama produk wajib diisi.',
            'items.*.qty.required'          => 'Qty wajib diisi.',
            'items.*.qty.min'               => 'Qty minimal 1.',
        ]);

        $items = collect($request->input('items', []))
            ->filter(fn ($item) => !empty(trim($item['product_name'] ?? '')) && (int) ($item['qty'] ?? 0) > 0)
            ->values();

        if ($items->isEmpty()) {
            return back()->withInput()->with('error', 'Minimal harus ada 1 item yang valid.');
        }

        $statusKirim = $request->status_kirim ?? 'Dikirim';
        $ekspedisi   = $request->ekspedisi;
        $service     = $request->service_pengiriman;

        if ($statusKirim === 'Diambil') {
            $ekspedisi = $ekspedisi ?: 'Diambil Sendiri';
            $service   = $service ?: null;
        }

        $created = 0;

        DB::beginTransaction();
        try {
            $todayPrefix = 'MM-' . date('Ymd') . '-';

            $lastManual = ManualModulOrder::where('manual_id', 'like', $todayPrefix . '%')
                ->lockForUpdate()
                ->orderByDesc('manual_id')
                ->value('manual_id');

            $nextNumber = 1;
            if ($lastManual) {
                $nextNumber = ((int) substr($lastManual, -4)) + 1;
            }

            $manualId = $todayPrefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            foreach ($items as $item) {
    $product = $this->resolveProduct($item);

    $productSku  = $product
        ? trim((string) ($product->label ?: $product->sku ?: $product->kode))
        : trim((string) ($item['product_sku'] ?? ''));

    $productName = trim((string) ($item['product_name'] ?? ''))
        ?: ($product->name ?? '');

    if ($productName === '') {
        continue;
    }

    // Ambil harga jual dari form (sudah total = satuan × qty)
    $hargaJual = (float) ($item['harga_jual'] ?? 0);

    $row = [
        'manual_id'          => $manualId,
        'order_id'           => $request->order_id,
        'order_date'         => $request->order_date ?? now(),
        'customer_name'      => $request->customer_name,
        'billing_first_name' => $request->billing_first_name,
        'billing_last_name'  => $request->billing_last_name,
        'product_sku'        => $productSku ?: null,
        'product_name'       => $productName,
        'qty'                => (int) $item['qty'],
        'price'              => $hargaJual,          // ← simpan ke kolom price
        'grup'               => $request->grup,
        'payment_method'     => $request->payment_method ?? 'manual',
        'status'             => $request->status ?? 'pending',
        'status_kirim'       => $statusKirim,
        'ekspedisi'          => $ekspedisi,
        'service_pengiriman' => $service,
        'shipping_address_1' => $request->shipping_address_1,
        'shipping_address_2' => $request->shipping_address_2,
        'shipping_city'      => $request->shipping_city,
        'phone'              => $request->phone ?? $request->shipping_phone,
        'order_weight'       => $request->order_weight,
        'catatan'            => $request->catatan,
        'is_processed'       => false,
        'billing_kelurahan'  => $request->billing_kelurahan,
        'billing_kecamatan'  => $request->billing_kecamatan,
        'shipping_kelurahan' => $request->shipping_kelurahan,
        'shipping_kecamatan' => $request->shipping_kecamatan,
    ];

    // Opsional: kalau ada kolom total, isi juga
    if (Schema::hasColumn('manual_modul_orders', 'total')) {
        $row['total'] = $hargaJual;
    }

    // Jenis order: Pasif ditandai seperti hasil Import Memo Pasif (SKU tampil ...JKTP, ikut pencocokan Shop)
    if (Schema::hasColumn('manual_modul_orders', 'jenis_pasif')) {
        $row['jenis_pasif'] = $request->input('jenis_order') === 'pasif' ? 'pasif' : null;
    }

    if (Schema::hasColumn('manual_modul_orders', 'product_id') && $product) {
        $row['product_id'] = $product->id;
    }

    ManualModulOrder::create($row);
    $created++;
}

            if ($created === 0) {
                DB::rollBack();
                return back()->withInput()->with('error', 'Tidak ada item valid yang bisa disimpan.');
            }

            DB::commit();

            return redirect()
                ->route('order-manual-modul.manual')
                ->with('success', "✅ Berhasil menyimpan {$created} item Manual Modul.<br>ID Manual: <strong>{$manualId}</strong>");
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Manual Modul Store Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    private function resolveProduct(array $item): ?Product
    {
        if (!empty($item['product_id'])) {
            $found = Product::find($item['product_id']);
            if ($found) {
                return $found;
            }
        }

        $sku = trim((string) ($item['product_sku'] ?? ''));
        if ($sku === '') {
            return null;
        }

        return Product::query()
            ->where(function ($q) use ($sku) {
                $q->where('label', $sku)
                  ->orWhere('sku', $sku)
                  ->orWhere('kode', $sku);
            })
            ->first();
    }

    public function manualEdit($id)
{
    $order = ManualModulOrder::findOrFail($id);

    // Cegah edit kalau sudah diproses
    if ($order->is_processed) {
        return redirect()
            ->route('order-manual-modul.manual')
            ->with('error', 'Data sudah diproses / dikunci, tidak bisa diedit.');
    }

    $customers = \App\Modules\Master\Models\UserExportBimbaShop::query()
        ->select([
            'ID',
            'user_login',
            'user_email',
            'display_name',
            'first_name',
            'last_name',
            'billing_first_name',
            'billing_last_name',
            'billing_company',
            'billing_address_1',
            'billing_address_2',
            'billing_city',
            'billing_postcode',
            'billing_state',
            'billing_country',
            'billing_phone',
            'billing_email',
        ])
        ->orderBy('display_name')
        ->get();

    return view('ordermanual::order-manual.modul.manual-edit', compact('order', 'customers'));
}

public function manualUpdate(Request $request, $id)
{
    $order = ManualModulOrder::findOrFail($id);

    if ($order->is_processed) {
        return redirect()
            ->route('order-manual-modul.manual')
            ->with('error', 'Data sudah diproses / dikunci, tidak bisa diedit.');
    }

    // Gabungkan order_date_date + order_date_time
    if ($request->filled('order_date_date')) {
        $time = $request->input('order_date_time') ?: '00:00';
        if (strlen($time) === 5) {
            $time .= ':00';
        }
        $request->merge([
            'order_date' => $request->order_date_date . ' ' . $time,
        ]);
    }

    if (!$request->filled('customer_name')) {
        $request->merge([
            'customer_name' => trim(
                $request->billing_company
                ?: $request->billing_first_name
                ?: ''
            ),
        ]);
    }

    $request->validate([
        'customer_name'      => 'required|string|max:150',
        'product_name'       => 'required|string|max:255',
        'qty'                => 'required|integer|min:1',
        'product_sku'        => 'nullable|string|max:100',
        'order_date'         => 'nullable|date',
        'order_id'           => 'nullable|string|max:100',
        'billing_last_name'  => 'nullable|string|max:50',
        'billing_first_name' => 'nullable|string|max:100',
        'status_kirim'       => 'nullable|string|max:50',
        'ekspedisi'          => 'nullable|string|max:100',
        'service_pengiriman' => 'nullable|string|max:50',
        'shipping_address_1' => 'nullable|string',
        'shipping_address_2' => 'nullable|string',
        'shipping_city'      => 'nullable|string|max:100',
        'phone'              => 'nullable|string|max:30',
        'catatan'            => 'nullable|string',
        'notes'              => 'nullable|string',
        'status'             => 'nullable|string|max:50',
        'payment_method'     => 'nullable|string|max:50',
        'order_weight'       => 'nullable|numeric',
        'harga_jual'         => 'nullable|numeric|min:0',
        'product_id'         => 'nullable|integer',
    ]);

    $statusKirim = $request->status_kirim ?? $order->status_kirim ?? 'Dikirim';
    $ekspedisi   = $request->ekspedisi;
    $service     = $request->service_pengiriman;

    if ($statusKirim === 'Diambil') {
        $ekspedisi = $ekspedisi ?: 'Diambil Sendiri';
        $service   = $service ?: null;
    }

    $hargaJual = (float) ($request->harga_jual ?? $order->price ?? 0);

    $data = [
        'customer_name'      => $request->customer_name,
        'product_name'       => $request->product_name,
        'qty'                => (int) $request->qty,
        'product_sku'        => $request->product_sku,
        'order_date'         => $request->order_date ?? $order->order_date,
        'order_id'           => $request->order_id,
        'billing_first_name' => $request->billing_first_name,
        'billing_last_name'  => $request->billing_last_name,
        'status_kirim'       => $statusKirim,
        'ekspedisi'          => $ekspedisi,
        'service_pengiriman' => $service,
        'shipping_address_1' => $request->shipping_address_1,
        'shipping_address_2' => $request->shipping_address_2,
        'shipping_city'      => $request->shipping_city,
        'phone'              => $request->phone ?? $request->shipping_phone,
        'catatan'            => $request->catatan,
        'notes'              => $request->notes,
        'status'             => $request->status ?? $order->status,
        'payment_method'     => $request->payment_method ?? $order->payment_method,
        'order_weight'       => $request->order_weight,
        'price'              => $hargaJual,   // ← ke kolom price
    // Baru
        'billing_kelurahan'  => $request->billing_kelurahan,
        'billing_kecamatan'  => $request->billing_kecamatan,
        'shipping_kelurahan' => $request->shipping_kelurahan,
        'shipping_kecamatan' => $request->shipping_kecamatan,
    ];

    if (Schema::hasColumn('manual_modul_orders', 'total')) {
        $data['total'] = $hargaJual;
    }

    if ($request->filled('jenis_order') && Schema::hasColumn('manual_modul_orders', 'jenis_pasif')) {
        $data['jenis_pasif'] = $request->input('jenis_order') === 'pasif' ? 'pasif' : null;
    }

    // Resolve product
    if (!empty($data['product_sku']) || $request->filled('product_id')) {
        $product = null;
        if ($request->filled('product_id')) {
            $product = Product::find($request->product_id);
        }
        if (!$product && !empty($data['product_sku'])) {
            $product = Product::query()
                ->where('label', $data['product_sku'])
                ->orWhere('sku', $data['product_sku'])
                ->orWhere('kode', $data['product_sku'])
                ->first();
        }
        if ($product) {
            $data['product_sku'] = trim((string) ($product->label ?: $product->sku ?: $product->kode));
            if (empty($data['product_name'])) {
                $data['product_name'] = $product->name;
            }
            if (Schema::hasColumn('manual_modul_orders', 'product_id')) {
                $data['product_id'] = $product->id;
            }
        }
    }

    $order->update($data);

    return redirect()
        ->route('order-manual-modul.manual')
        ->with('success', '✅ Data Manual Modul berhasil diupdate.');
}

    public function getFilteredIds(Request $request)
    {
        $query = ManualModulOrder::query()->where(function ($q) {
            $q->where('is_processed', 0)->orWhereNull('is_processed');
        });

        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        if ($request->filled('order_id')) {
            $query->where('order_id', 'like', '%' . $request->order_id . '%');
        }
        if ($request->filled('customer_name')) {
            $query->where('customer_name', 'like', '%' . $request->customer_name . '%');
        }
        if ($request->filled('product_name')) {
            $query->where('product_name', 'like', '%' . $request->product_name . '%');
        }
        if ($request->filled('product_sku')) {
            $query->where('product_sku', 'like', '%' . $request->product_sku . '%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('grup')) {
            $query->where('grup', $request->grup);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $ids = $query->pluck('id');

        return response()->json([
            'ids'   => $ids->values(),
            'count' => $ids->count(),
        ]);
    }

    public function getModalData(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return response()->json([]);
        }

        $mismatchMap = UnitNamaMismatch::where('is_resolved', false)
            ->get()
            ->keyBy(fn ($m) => trim((string) $m->no_cab))
            ->map(fn ($m) => [
                'nama_excel'  => $m->nama_excel,
                'nama_master' => $m->nama_master,
            ])
            ->all();

        $data = ManualModulOrder::whereIn('id', $ids)
            ->get()
            ->map(function ($item) use ($mismatchMap) {
                $jasaKurir = $item->ekspedisi ?: 'Lion Parcel';
                $service   = $item->service_pengiriman ?: 'REGPACK';

                $statusKirim = $item->status_kirim
                    ?: ((($item->ship_total ?? 0) > 0) ? 'Dikirim' : 'Diambil');

                $noCab      = trim($item->billing_last_name ?? '');
                $mismatch   = $mismatchMap[$noCab] ?? null;
                $isMismatch = (bool) $mismatch
                    || str_contains($item->catatan ?? '', 'NAMA_MISMATCH')
                    || str_contains($item->notes ?? '', 'NAMA_MISMATCH');

                $paymentDate = $item->payment_date
                    ? Carbon::parse($item->payment_date)->format('d/m/Y H:i')
                    : null;

                $processedAt = $item->processed_at
                    ? Carbon::parse($item->processed_at)->format('d/m/Y H:i')
                    : null;

                return [
                    'id'                => $item->id,
                    'invoice'           => $item->order_id ?? '-',
                    'to_customer'       => $item->customer_name ?? '-',
                    'pesanan'           => $item->product_name ?? $item->product_sku ?? '-',
                    'payment_date'      => $paymentDate,
                    'payment_channel'   => $item->payment_method ?? 'manual',
                    'status_pembayaran' => 'MANUAL',
                    'status_kirim'      => $statusKirim,
                    'vendor'            => 'Manual / Modul',
                    'jasa_kurir'        => $jasaKurir,
                    'service_kurir'     => $service,
                    'grup'              => $item->grup,
                    'is_processed'      => (bool) $item->is_processed,
                    'processed_at'      => $processedAt,
                    'is_mismatch'       => $isMismatch,
                    'nama_excel'        => $mismatch['nama_excel'] ?? null,
                    'nama_master'       => $mismatch['nama_master'] ?? null,
                ];
            });

        return response()->json($data);
    }

    public function bulkAction(Request $request)
{
    $action  = $request->input('action');
    $perItem = $request->input('per_item');

    if ($action !== 'processed' || empty($perItem)) {
        return back()->with('error', 'Data tidak valid.');
    }

    $updates = json_decode($perItem, true);

    if (empty($updates) || !is_array($updates)) {
        return back()->with('error', 'Tidak ada data yang dipilih.');
    }

    $now = Carbon::now('Asia/Jakarta');
    $successCount = 0;
    $errors = [];

    foreach ($updates as $update) {
        $id = $update['id'] ?? null;
        if (!$id) continue;

        $order = ManualModulOrder::find($id);
        if (!$order || $order->is_processed) continue;

        // Order pasif wajib punya ID Pesan (nomor order Shop) sebelum PL diterbitkan
        if ($order->jenis_pasif === 'pasif' && trim((string) $order->order_id) === '') {
            $errors[] = 'Order ' . e((string) ($order->nama_unit ?? $order->id)) . ' (pasif) belum punya ID Pesan. Isi ID Pesan dulu.';
            continue;
        }

        $statusKirim  = $update['status_kirim'] ?? $order->status_kirim ?? 'Dikirim';
        $jasaKurir    = $update['jasa_kurir'] ?? $order->ekspedisi;
        $serviceKurir = $update['service_kurir'] ?? $order->service_pengiriman;
        $catatanBaru  = $update['catatan'] ?? null;

        if ($statusKirim === 'Diambil') {
            $jasaKurir    = $jasaKurir ?: 'Diambil Sendiri';
            $serviceKurir = $serviceKurir ?: null;
        }

        // Estimasi
        $baseDate = $order->payment_date
            ? Carbon::parse($order->payment_date)
            : ($order->order_date ? Carbon::parse($order->order_date) : $now);

        $estimasiPrintPl = $order->estimasi_print_pl
            ? Carbon::parse($order->estimasi_print_pl)
            : null;

        $estimasiPersiapan = $order->estimasi_persiapan
            ? Carbon::parse($order->estimasi_persiapan)
            : null;

        if (!$estimasiPrintPl) {
            $estimasiPrintPl = $baseDate->hour < 12
                ? $baseDate->copy()
                : $baseDate->copy()->addDay();

            while ($estimasiPrintPl->isSunday()) {
                $estimasiPrintPl->addDay();
            }

            $estimasiPersiapan = $estimasiPrintPl->copy()->addWeekdays(2);
        }

        $catatan = $order->catatan ?? '';
        if ($catatanBaru) {
            $catatan .= ($catatan ? "\n\n" : '')
                . 'Di proses bulk pada ' . $now->format('d/m/Y H:i') . ': ' . trim($catatanBaru);
        }

        // Kategori
        $namaBarang = trim($order->product_name ?? $order->product_sku ?? '');
        $namaLower  = strtolower($namaBarang);
        $skuUpper   = strtoupper(trim($order->product_sku ?? ''));

        if (str_contains($namaLower, 'majalah') || preg_match('/\bM\d{2,4}\b/i', $namaBarang)) {
            $kategoriOrder = 'Majalah';
        } elseif (str_contains($namaLower, 'sertifikat') || str_contains($skuUpper, 'STA') || str_contains($skuUpper, 'STPB')) {
            $kategoriOrder = 'Sertifikat';
        } else {
            $kategoriOrder = 'Modul';
        }

        try {
            $this->denganKunciPl(function () use (
                $order, $now, $statusKirim, $jasaKurir, $serviceKurir,
                $estimasiPrintPl, $estimasiPersiapan, $catatan, $kategoriOrder
            ) {
                // 0. Cegah proses ganda (klik dua kali / dua orang bersamaan): baca ulang status dengan kunci baris
                if ($order->newQuery()->whereKey($order->id)->lockForUpdate()->value('is_processed')) {
                    throw new \RuntimeException('Order sudah diproses sebelumnya.');
                }

                // 1. Update order
                $order->update([
                    'status_kirim'       => $statusKirim,
                    'ekspedisi'          => $jasaKurir,
                    'service_pengiriman' => $serviceKurir,
                    'is_processed'       => true,
                    'processed_at'       => $now,
                    'status'             => 'processing',
                    'estimasi_print_pl'  => $estimasiPrintPl,
                    'estimasi_persiapan' => $estimasiPersiapan,
                    'catatan'            => $catatan ?: $order->catatan,
                ]);

                // 2. Generate No PL
                $datePart = $now->format('ymd');
                $lastPl = DB::table('manual_modul_realisasis')
                    ->where('no_pl', 'like', "PL-MM-{$datePart}-%")
                    ->orderByDesc('no_pl')
                    ->value('no_pl');

                $nextSeq = $lastPl ? ((int) substr($lastPl, -4)) + 1 : 1;
                $noPl = 'PL-MM-' . $datePart . '-' . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

                // 3. Rekap Aktual Modul
                $realisasiId = DB::table('manual_modul_realisasis')->insertGetId([
                    'manual_modul_order_id' => $order->id,
                    'no_pl'                 => $noPl,
                    'tgl_turun_pl'          => $now->toDateString(),
                    'nama_unit'             => $order->customer_name,
                    'billing_last_name'     => $order->billing_last_name,
                    'billing_company'       => $order->customer_name,
                    'kategori_order'        => $kategoriOrder,
                    'nama_barang'           => $order->product_name,
                    'rekap_number'          => null,
                    'picking_printed_at'    => null,
                    'printed_at'            => null,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);

                // 4. Picking Modul
                $modulPickingId = DB::table('manual_modul_pickings')->insertGetId([
                    'manual_modul_realisasi_id' => $realisasiId,
                    'status'                    => 'pending',
                    'printed_at'                => null,
                    'created_at'                => $now,
                    'updated_at'                => $now,
                ]);

                DB::table('manual_modul_picking_items')->insert([
                    'manual_modul_picking_id' => $modulPickingId,
                    'item_sku'                => $order->product_sku,
                    'item_name'               => $order->product_name,
                    'qty'                     => $order->qty ?? 1,
                    'created_at'              => $now,
                    'updated_at'              => $now,
                ]);

                // =====================================================
                // 5. Insert ke manual_realisasi + manual_pickings
                //    (tanpa try-catch supaya error muncul)
                // =====================================================

                // 5a. manual_realisasi
                $manualRealisasiData = [
                    'no_pl'             => $noPl,
                    'tgl_turun_pl'      => $now->toDateString(),
                    'nama_unit'         => $order->customer_name,
                    'billing_last_name' => $order->billing_last_name,
                    'billing_company'   => $order->customer_name,
                    'kategori_order'    => $kategoriOrder,
                    'nama_barang'       => $order->product_name,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];

                // Kolom yang sering ada / mungkin wajib
                $extra = [
                    'manual_order_id'           => $order->id,
                    'id_pesan'                  => $order->order_id,
                    'no_ps'                     => $order->order_id,
                    'grup'                      => $order->grup,
                    'pengiriman'                => $jasaKurir,
                    'service_pengiriman'        => $serviceKurir,
                    'tgl_order'                 => $order->order_date ? Carbon::parse($order->order_date)->toDateString() : $now->toDateString(),
                    'waktu_estimasi_persiapan'  => $estimasiPersiapan,
                    'tgl_estimasi'              => $estimasiPersiapan,
                    'payment_date'              => $order->payment_date,
                    'tgl_bayar'                 => $order->payment_date,
                    'rekap_number'              => null,
                    'picking_printed_at'        => null,
                    'printed_at'                => null,
                ];

                foreach ($extra as $col => $val) {
                    if (Schema::hasColumn('manual_realisasi', $col)) {
                        $manualRealisasiData[$col] = $val;
                    }
                }

                $manualRealisasiId = DB::table('manual_realisasi')->insertGetId($manualRealisasiData);

                // 5b. manual_pickings
                $manualPickingData = [
                    'manual_realisasi_id'      => $manualRealisasiId,
                    'no_pl'                    => $noPl,
                    'nama_unit'                => $order->customer_name,
                    'billing_last_name'        => $order->billing_last_name,
                    'billing_company'          => $order->customer_name,
                    'kategori_order'           => $kategoriOrder,
                    'pesanan'                  => $order->product_name,
                    'status'                   => 'pending',
                    'status_persiapan'         => 'Belum',
                    'printed_at'               => null,
                    'created_at'               => $now,
                    'updated_at'               => $now,
                    'created_by'               => Auth::id(),
                ];

                $extraPicking = [
                    'manual_order_id'           => $order->id,
                    'id_pesan'                  => $order->order_id,
                    'no_ps'                     => $order->order_id,
                    'grup'                      => $order->grup,
                    'payment_date'              => $order->payment_date,
                    'tgl_order'                 => $order->order_date ? Carbon::parse($order->order_date)->toDateString() : $now->toDateString(),
                    'waktu_estimasi_persiapan'  => $estimasiPersiapan,
                    'ekspedisi'                 => $jasaKurir,
                    'service_pengiriman'        => $serviceKurir,
                ];

                foreach ($extraPicking as $col => $val) {
                    if (Schema::hasColumn('manual_pickings', $col)) {
                        $manualPickingData[$col] = $val;
                    }
                }

                $manualPickingId = DB::table('manual_pickings')->insertGetId($manualPickingData);

                // 5c. Item
                $itemData = [
                    'manual_picking_id' => $manualPickingId,
                    'item_sku'          => $order->product_sku,
                    'item_name'         => $order->product_name,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];

                if (Schema::hasColumn('manual_picking_items', 'qty')) {
                    $itemData['qty'] = $order->qty ?? 1;
                }
                if (Schema::hasColumn('manual_picking_items', 'item_qty')) {
                    $itemData['item_qty'] = $order->qty ?? 1;
                }

                DB::table('manual_picking_items')->insert($itemData);
            });

            $successCount++;
        } catch (\Throwable $e) {
            $errors[] = "ID {$id}: " . $e->getMessage();
            Log::error('Bulk Modul gagal id ' . $id . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    $msg = "✅ Berhasil memproses <strong>{$successCount}</strong> data modul.";

    if (!empty($errors)) {
        $msg .= '<br><br><span class="text-danger">Gagal: ' . implode('<br>', $errors) . '</span>';
    }

    return redirect()
        ->route('order-manual-modul.manual')
        ->with($successCount > 0 ? 'success' : 'error', $msg);
}

/**
 * Jalankan proses PL di dalam transaksi dengan kunci global, supaya nomor PL (ambil terakhir + 1)
 * tidak bisa kembar bila dua proses berjalan bersamaan. Bila cache tidak mendukung kunci, tetap berjalan tanpa kunci.
 */
private function denganKunciPl(\Closure $kerja)
{
    try {
        $kunci = \Illuminate\Support\Facades\Cache::lock('no-pl-mm', 20);
    } catch (\Throwable $e) {
        return DB::transaction($kerja);
    }

    return $kunci->block(10, function () use ($kerja) {
        return DB::transaction($kerja);
    });
}
}
