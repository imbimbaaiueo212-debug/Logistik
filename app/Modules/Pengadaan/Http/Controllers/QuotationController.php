<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Modules\Pengadaan\Models\Quotation;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\Supplier;
use App\Modules\Pengadaan\Models\QuotationItem;
use App\Modules\Pengadaan\Models\QuotationSupplier;
use App\Modules\Pengadaan\Models\QuotationSupplierItem;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use App\Modules\Pengadaan\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Modules\Pengadaan\Services\DokumenCetak;

class QuotationController extends Controller
{
    /** Alamat email tujuan saat tombol Kirim ditekan. */
    const EMAIL_TUJUAN = 'robiensyah22@gmail.com';

    public function index()
{
    $quotations = Quotation::with([
        'items.product',
        'suppliers.supplier',
        'supplierItems'
    ])->latest()->get();

    return view('pengadaan::quotation.index', compact('quotations'));
}

    public function create()
    {
        $products = Product::all();
        $suppliers = Supplier::all();

        return view('pengadaan::quotation.create', compact('products','suppliers'));
    }

    public function store(Request $request)
{
    $request->validate([
        'supplier_id' => 'required|exists:suppliers,id',
        'date' => 'required|date',
        'items' => 'required|array|min:1'
    ]);

    DB::transaction(function () use ($request) {

        $quotation = Quotation::create([
            'number' => 'PR-' . time(),
            'date' => $request->date,
            'status' => 'draft',
            'total' => $request->total ?? 0
        ]);

        $qs = QuotationSupplier::create([
            'quotation_id' => $quotation->id,
            'supplier_id' => $request->supplier_id
        ]);

        foreach ($request->items as $item) {

            if (
                empty($item['product_id']) ||
                empty($item['qty']) ||
                $item['qty'] <= 0
            ) continue;

            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'product_id' => $item['product_id'],
                'qty' => $item['qty']
            ]);

            QuotationSupplierItem::create([
                'quotation_supplier_id' => $qs->id,
                'product_id' => $item['product_id'],
                'price' => isset($item['price']) ? (float)$item['price'] : 0
            ]);
        }
    });

    return redirect()->route('quotation.index')
        ->with('success', 'Purchase Request berhasil dibuat');
}

public function edit($id)
{
    $cek = Quotation::findOrFail($id);
    if ($cek->status !== 'draft') {
        return redirect()->route('quotation.index')->with('error', 'Purchase Request yang sudah dikirim, di-approve, atau dijadikan PO tidak bisa diedit.');
    }

    $quotation = Quotation::with([
        'items.product',
        'suppliers.supplier',
        'suppliers.items'
    ])->findOrFail($id);

    $suppliers = Supplier::all();

    return view('pengadaan::quotation.edit', compact('quotation', 'suppliers'));
}

public function update(Request $request, $id)
{
    $cek = Quotation::findOrFail($id);
    if ($cek->status !== 'draft') {
        return redirect()->route('quotation.index')->with('error', 'Purchase Request yang sudah dikirim, di-approve, atau dijadikan PO tidak bisa diedit.');
    }

    $request->validate([
        'date' => 'required|date',
        'items' => 'required|array|min:1'
    ]);

    DB::transaction(function () use ($request, $id) {

        $quotation = Quotation::findOrFail($id);

        // update header
        $quotation->update([
            'date' => $request->date,
            'total' => $request->total ?? 0
        ]);

        // 🔥 HAPUS ITEM LAMA
        QuotationItem::where('quotation_id', $quotation->id)->delete();

        // 🔥 AMBIL supplier quotation
        $qs = QuotationSupplier::where('quotation_id', $quotation->id)->first();

        QuotationSupplierItem::where('quotation_supplier_id', $qs->id)->delete();

        // 🔥 SIMPAN ULANG
        foreach ($request->items as $item) {

            if (
                empty($item['product_id']) ||
                empty($item['qty']) ||
                $item['qty'] <= 0
            ) continue;

            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'product_id' => $item['product_id'],
                'qty' => $item['qty']
            ]);

            QuotationSupplierItem::create([
                'quotation_supplier_id' => $qs->id,
                'product_id' => $item['product_id'],
                'price' => $item['price'] ?? 0
            ]);
        }
    });

    return redirect()->route('quotation.show', $id)
        ->with('success', 'Purchase Request berhasil diupdate');
}

    public function show($id)
{
    $quotation = Quotation::with(
        'items.product',
        'suppliers.supplier',
        'suppliers.items.product'
    )->findOrFail($id);

    return view('pengadaan::quotation.show', compact('quotation'));
}

    // 🔥 CONVERT KE PO
   public function convertToPO($id, $supplierId)
{
    $quotation = Quotation::with(['items', 'suppliers.items'])->findOrFail($id);

    // ❗ VALIDASI STATUS
    if ($quotation->status !== 'approved') {
        return back()->with('error', 'Purchase Request harus di-approve dulu');
    }

    try {
        $this->buatPo($quotation, $supplierId);
    } catch (\Throwable $e) {
        report($e);

        return back()->with('error', 'Gagal membuat PO: ' . $e->getMessage());
    }

    return back()->with('success', 'Berhasil convert ke Purchase Order');
}

/** Buat PO dari quotation (harga dibekukan dari quotation) dan ubah status quotation menjadi "created PO". */
private function buatPo(Quotation $quotation, $supplierId): PurchaseOrder
{
    $quotation->loadMissing(['items', 'suppliers.items']);

    return DB::transaction(function () use ($quotation, $supplierId) {

        $supplier = $quotation->suppliers->where('supplier_id', $supplierId)->first();
        if (! $supplier) {
            throw new \Exception('Supplier tidak ditemukan di Purchase Request');
        }

        $po = PurchaseOrder::create([
            'supplier_id' => $supplierId,
            'date' => now(),
            'status' => 'draft',
            'total' => 0,
        ]);

        $total = 0;

        foreach ($quotation->items as $item) {
            $supplierItem = $supplier->items->where('product_id', $item->product_id)->first();

            $price = $supplierItem->price ?? 0;
            $subtotal = $item->qty * $price;
            $total += $subtotal;

            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $item->product_id,
                'qty' => $item->qty,
                'price' => $price,
                'subtotal' => $subtotal,
            ]);
        }

        $po->update(['total' => $total]);

        // tautkan PO ke quotation asalnya (bila kolomnya sudah ada)
        if (\Illuminate\Support\Facades\Schema::hasColumn('purchase_orders', 'quotation_id')) {
            DB::table('purchase_orders')->where('id', $po->id)->update(['quotation_id' => $quotation->id]);
        }

        $quotation->update(['status' => 'created PO']);

        return $po;
    });
}

/**
 * Setujui quotation lalu langsung buat PO-nya.
 * Kembalian: [PurchaseOrder|null, pesanError|null]. Kalau PO gagal dibuat, status tetap "approved".
 */
private function setujuiDanBuatPo(Quotation $quotation, string $oleh): array
{
    $quotation->update(['status' => 'approved']);

    if (\Illuminate\Support\Facades\Schema::hasColumn('quotations', 'disetujui_oleh')) {
        DB::table('quotations')->where('id', $quotation->id)->update([
            'disetujui_oleh'  => $oleh,
            'disetujui_pada'  => now(),
        ]);
    }

    try {
        $supplierId = optional($quotation->suppliers->first())->supplier_id;
        $po = $this->buatPo($quotation->fresh(['items', 'suppliers.items']), $supplierId);

        return [$po, null];
    } catch (\Throwable $e) {
        report($e);

        return [null, $e->getMessage()];
    }
}

   public function getProductsBySupplier($supplierId)
{
    $supplier = Supplier::with('products')->findOrFail($supplierId);

    $products = $supplier->products->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->name,
            // Harga khusus supplier (kalau diisi > 0) dipakai; kalau tidak, ikut Harga Beli produk (Master Produk).
            'price' => ((float) ($p->pivot->price ?? 0) > 0) ? (float) $p->pivot->price : (float) $p->harga_beli
        ];
    });

    return response()->json($products);
}

public function send($id)
{
    $quotation = Quotation::with(['items.product', 'suppliers.supplier', 'suppliers.items'])->findOrFail($id);

    if ($quotation->status !== 'draft') {
        return back()->with('error', 'Purchase Request ini sudah dikirim.');
    }

    $data = $this->dataKirim($quotation);
    $data['kopPath'] = DokumenCetak::kopPath();
    $data['linkSetuju'] = route('quotation.respon', ['id' => $quotation->id, 'aksi' => 'approve']);
    $data['linkTolak']  = route('quotation.respon', ['id' => $quotation->id, 'aksi' => 'reject']);
    $nama = 'Purchase-Request-' . preg_replace('/[^A-Za-z0-9\-_.]/', '', (string) $data['nomor']);

    try {
        $pdf = DokumenCetak::pdf($data);
        $xlsx = DokumenCetak::excel($data);

        Mail::send('pengadaan::quotation.email', $data, function ($m) use ($data, $nama, $pdf, $xlsx) {
            $m->to(self::EMAIL_TUJUAN)
              ->subject('Purchase Request ' . $data['nomor'] . ' - ' . $data['supplier']);
            $m->attachData($pdf, $nama . '.pdf', ['mime' => 'application/pdf']);
            $m->attachData($xlsx, $nama . '.xlsx', ['mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        });
    } catch (\Throwable $e) {
        report($e);

        return back()->with('error', 'Email gagal dikirim, status tetap Draft. Pesan: ' . $e->getMessage());
    }

    $quotation->update(['status' => 'sent']);

    return back()->with('success', 'Purchase Request dikirim ke ' . self::EMAIL_TUJUAN . ' (lampiran PDF dan Excel).');
}

/** Susun data quotation untuk email, PDF, dan Excel. */
private function dataKirim(Quotation $quotation): array
{
    $qs = $quotation->suppliers->first();
    $supplier = optional(optional($qs)->supplier);
    $harga = $qs ? $qs->items->keyBy('product_id') : collect();

    $baris = [];
    $total = 0;
    foreach ($quotation->items as $i => $it) {
        $h = (float) optional($harga->get($it->product_id))->price;
        $sub = $h * (float) $it->qty;
        $total += $sub;
        $baris[] = [
            'no'       => $i + 1,
            'produk'   => optional($it->product)->name ?? '-',
            'label'    => optional($it->product)->label ?? '',
            'satuan'   => optional($it->product)->satuan ?? '',
            'qty'      => (float) $it->qty,
            'harga'    => $h,
            'subtotal' => $sub,
        ];
    }

    return [
        'id'       => $quotation->id,
        'judul'    => 'PURCHASE REQUEST',
        'nomor'    => preg_replace('/^QT-/', 'PR-', (string) ($quotation->number ?? ('PR-' . $quotation->id))),
        'periode'  => \Carbon\Carbon::parse($quotation->date)->format('Y'),
        'tanggal'  => \Carbon\Carbon::parse($quotation->date)->format('d/m/Y'),
        'tanggalPanjang' => DokumenCetak::tanggalPanjang($quotation->date),
        'supplier' => $supplier->nama_supplier ?? $supplier->name ?? '-',
        'kepada'   => $supplier->nama_supplier ?? $supplier->name ?? '-',
        'emailSupplier' => trim((string) ($supplier->email ?? '')),
        'dari'     => 'Logistik biMBA AIUEO',
        'baris'    => $baris,
        'total'    => $total,
    ];
}

public function approve($id)
{
    $quotation = Quotation::with(['items', 'suppliers.items'])->findOrFail($id);

    if ($quotation->status !== 'sent') {
        return back()->with('error', 'Purchase Request belum dikirim');
    }

    [$po, $error] = $this->setujuiDanBuatPo($quotation, optional(Auth::user())->name ?? '-');

    if (! $po) {
        return back()->with('error', 'Purchase Request disetujui, tetapi PO gagal dibuat: ' . $error . ' Gunakan tombol Convert PO untuk mencoba lagi.');
    }

    return back()->with('success', 'Purchase Request disetujui dan PO #' . $po->id . ' langsung dibuat.');
}

public function reject($id)
{
    $quotation = Quotation::findOrFail($id);

    $quotation->update([
        'status' => 'rejected'
    ]);

    return back()->with('success', 'Purchase Request ditolak');
}

/** Data cetak quotation yang sudah disetujui (dengan tanda tangan). */
private function dataCetak($id): array
{
    $q = Quotation::with(['items.product', 'suppliers.supplier', 'suppliers.items'])->findOrFail($id);
    abort_unless(in_array($q->status, ['approved', 'created PO'], true), 403, 'Purchase Request belum disetujui.');

    $oleh = $q->disetujui_oleh ?? '-';
    $waktu = $q->disetujui_pada ? \Carbon\Carbon::parse($q->disetujui_pada)->format('d/m/Y H:i') : '';

    return DokumenCetak::denganTtd($this->dataKirim($q), $oleh ?: '-', $waktu);
}

/** PDF quotation bertanda tangan (dibuka di tab baru untuk dicetak). */
public function pdf($id)
{
    $d = $this->dataCetak($id);
    $nama = 'Purchase-Request-' . preg_replace('/[^A-Za-z0-9\-_.]/', '', (string) $d['nomor']);

    return response(DokumenCetak::pdf($d), 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $nama . '.pdf"',
    ]);
}

/** Excel quotation bertanda tangan. */
public function excel($id)
{
    $d = $this->dataCetak($id);
    $nama = 'Purchase-Request-' . preg_replace('/[^A-Za-z0-9\-_.]/', '', (string) $d['nomor']);

    return response(DokumenCetak::excel($d), 200, [
        'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => 'attachment; filename="' . $nama . '.xlsx"',
    ]);
}

/** Halaman konfirmasi dari link email (harus login). */
public function responForm(Request $request, $id, $aksi)
{
    abort_unless(in_array($aksi, ['approve', 'reject'], true), 404);

    $quotation = Quotation::findOrFail($id);
    $data = $this->dataKirim($quotation->load(['items.product', 'suppliers.supplier', 'suppliers.items']));

    return view('pengadaan::quotation.respon', $data + [
        'aksi'   => $aksi,
        'status' => $quotation->status,
        'hasil'  => null,
    ]);
}

/**
 * Kirim PO ke email supplier (dipanggil saat Purchase Request disetujui).
 * $data = data cetak PR yang sudah bertanda tangan. Kembalian: ['status' => terkirim|gagal|tanpa_email|tanpa_po, 'email', 'pesan'].
 */
private function kirimPoKeSupplier(array $data, $po): array
{
    $email = $data['emailSupplier'] ?? '';
    $hasil = ['status' => 'tanpa_po', 'email' => $email, 'supplier' => $data['supplier'], 'pesan' => 'PO belum terbentuk, jadi email ke supplier belum dikirim.'];

    if (! $po) {
        return $hasil;
    }
    if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hasil['status'] = 'tanpa_email';
        $hasil['pesan'] = 'Email supplier belum diisi (atau tidak valid). Isi di menu Supplier lalu kirim ulang dari halaman PO.';

        return $hasil;
    }

    try {
        $d = $data;
        $d['judul']   = 'PURCHASE ORDER';
        $d['nomor']   = 'PO.' . $po->id;
        $d['rujukan'] = $data['nomor'];
        $d['kopPath'] = DokumenCetak::kopPath();
        $nama = 'Purchase-Order-PO' . $po->id;
        $pdf = DokumenCetak::pdf($d);
        $xls = DokumenCetak::excel($d);

        Mail::send('pengadaan::quotation.email_supplier', $d, function ($m) use ($d, $email, $nama, $pdf, $xls) {
            $m->to($email)->subject('Purchase Order ' . $d['nomor'] . ' - biMBA AIUEO');
            $m->attachData($pdf, $nama . '.pdf', ['mime' => 'application/pdf']);
            $m->attachData($xls, $nama . '.xlsx', ['mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        });
        $hasil['status'] = 'terkirim';
        $hasil['pesan'] = 'PO ' . $d['nomor'] . ' sudah dikirim ke ' . $email . '.';
    } catch (\Throwable $e) {
        report($e);
        $hasil['status'] = 'gagal';
        $hasil['pesan'] = 'Email ke supplier gagal dikirim: ' . $e->getMessage();
    }

    return $hasil;
}

/** Proses setuju / tolak dari link email, lalu kabari lewat email. */
public function responSimpan(Request $request, $id, $aksi)
{
    abort_unless(in_array($aksi, ['approve', 'reject'], true), 404);

    $quotation = Quotation::with(['items.product', 'suppliers.supplier', 'suppliers.items'])->findOrFail($id);
    $data = $this->dataKirim($quotation);

    // Keputusan hanya bisa diambil selama quotation masih berstatus "sent" (sekali pakai).
    if ($quotation->status !== 'sent') {
        return view('pengadaan::quotation.respon', $data + ['aksi' => $aksi, 'status' => $quotation->status, 'hasil' => null]);
    }

    $catatan = trim((string) $request->input('catatan', ''));
    $oleh = optional(Auth::user())->name ?? '-';
    $waktu = now()->format('d/m/Y H:i');
    $po = null;
    $poError = null;
    $lampiran = [];

    if ($aksi === 'approve') {
        [$po, $poError] = $this->setujuiDanBuatPo($quotation, $oleh);

        // PDF dan Excel versi bertanda tangan
        $data = DokumenCetak::denganTtd($data, $oleh, $waktu);
        try {
            $nama = 'Purchase-Request-' . preg_replace('/[^A-Za-z0-9\-_.]/', '', (string) $data['nomor']) . '-disetujui';
            $lampiran[] = [DokumenCetak::pdf($data), $nama . '.pdf', 'application/pdf'];
            $lampiran[] = [DokumenCetak::excel($data), $nama . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        } catch (\Throwable $e) {
            report($e);
            $lampiran = [];
        }
    } else {
        $quotation->update(['status' => 'rejected']);
    }

    // Setelah disetujui: kirim PO (PDF + Excel bertanda tangan) ke email supplier.
    $kirimSupplier = null;
    if ($aksi === 'approve') {
        $kirimSupplier = $this->kirimPoKeSupplier($data, $po);
    }

    try {
        Mail::send('pengadaan::quotation.notif', $data + [
            'aksi'     => $aksi,
            'catatan'  => $catatan,
            'waktu'    => $waktu,
            'oleh'     => $oleh,
            'po'       => $po,
            'poError'  => $poError,
            'kirimSupplier' => $kirimSupplier,
            'adaTtd'   => ! empty($data['ttdPath'] ?? null),
        ], function ($m) use ($data, $aksi, $lampiran) {
            $m->to(self::EMAIL_TUJUAN)->subject(
                'Purchase Request ' . $data['nomor'] . ($aksi === 'approve' ? ' DISETUJUI' : ' DITOLAK') . ' - ' . $data['supplier']
            );
            foreach ($lampiran as [$isi, $nama, $mime]) {
                $m->attachData($isi, $nama, ['mime' => $mime]);
            }
        });
    } catch (\Throwable $e) {
        report($e);
    }

    return view('pengadaan::quotation.respon', $data + [
        'aksi'    => $aksi,
        'status'  => $quotation->fresh()->status,
        'hasil'   => $aksi,
        'poId'    => optional($po)->id,
        'poError' => $poError,
        'kirimSupplier' => $kirimSupplier,
    ]);
}

}
