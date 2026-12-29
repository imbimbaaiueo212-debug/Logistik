<?php

namespace App\Modules\OrderManual\Http\Controllers\Modul;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\Product;
use App\Modules\OrderManual\Models\ManualModulOrder;
use App\Modules\OrderManual\Models\ManualPasifImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tanda Terima Pengeluaran Barang untuk unit Pasif yang memesan kaos / ATK
 * (data murid berasal dari file Kaos & ATK yang diimport lewat Order Pasif).
 */
class TandaTerimaPasifController extends Controller
{
    /**
     * Aturan MAJALAH mengikuti Excel (sheet "Tanda Terima": kolom Rumus -> VLOOKUP ke sheet "validasi").
     * Rumus = 6 digit flag (1 = murid memesan, 0 = tidak), urutan:
     *   kaos pendek, kaos panjang, KPK, TASMBA, BCABS.01, BCABS.02   (contoh 101110)
     *
     * RUMUS_MAJALAH: isi persis tabel "validasi" bila ingin mengikuti Excel sepenuhnya, mis. '101110' => 1.
     * Rumus yang tidak tercantum memakai aturan dasar (lihat jumlahMajalah).
     */
    public const RUMUS_MAJALAH = [
        // '101110' => 1,
        // '001000' => 0,
    ];

    public static function rumusMurid(array $item): string
    {
        $pendek = $panjang = 0;
        foreach ($item as $kode => $qty) {
            if (self::kodeKaos($kode) && $qty > 0) {
                self::kaosPanjang($kode) ? $panjang = 1 : $pendek = 1;
            }
        }
        $f = fn (string $k) => (int) (($item[$k] ?? 0) > 0);

        return $pendek . $panjang . $f('KPK') . $f('TASMBA') . $f('BCABS.01') . $f('BCABS.02');
    }

    /**
     * Jumlah majalah mengikuti tabel "validasi" Excel (dipakai dalam PAKET):
     * majalah = yang terkecil dari (kaos pendek + panjang, KPK, TASMBA, BCABS.01 + BCABS.02), dibulatkan ke bawah.
     * Jadi wajib punya kaos, KPK, TASMBA dan minimal satu BCABS; jumlahnya mengikuti yang paling sedikit
     * (mis. 2 kaos, 2 KPK, 2 TASMBA, 2 BCABS = 2 majalah; 1 kaos, 2 KPK, 2 TASMBA, 2 BCABS = 1 majalah).
     * Satu pengecualian yang tertulis di tabel Excel: pola 101001 (kaos, KPK, BCABS.02 tanpa TASMBA) = 1.
     */
    public static function jumlahMajalah(string $rumus, array $itemPaket = []): int
    {
        if (array_key_exists($rumus, self::RUMUS_MAJALAH)) {
            return (int) self::RUMUS_MAJALAH[$rumus];
        }
        if ($rumus === '101001') {
            return 1;
        }

        $kaos = 0.0;
        foreach ($itemPaket as $kode => $qty) {
            if (self::kodeKaos((string) $kode)) {
                $kaos += (float) $qty;
            }
        }
        $kpk    = (float) ($itemPaket['KPK'] ?? 0);
        $tas    = (float) ($itemPaket['TASMBA'] ?? 0);
        $bcabs  = (float) ($itemPaket['BCABS.01'] ?? 0) + (float) ($itemPaket['BCABS.02'] ?? 0);

        return (int) floor(min($kaos, $kpk, $tas, $bcabs) + 1e-9);
    }

    public function index(Request $request)
    {
        $imports = ManualPasifImport::where('jenis', ManualPasifImport::MODUL)->orderByDesc('id')->get();
        $import  = $request->filled('import')
            ? $imports->firstWhere('id', (int) $request->import)
            : $imports->first();

        $units = [];
        if ($import) {
            $units = $this->susunUnit($import->id);
        }

        $edisi = strtoupper(trim((string) $request->input('edisi')));

        return view('ordermanual::order-manual.modul.tanda-terima-pasif', compact('imports', 'import', 'units', 'edisi'));
    }

    public function cetak(Request $request)
    {
        $import = ManualPasifImport::findOrFail((int) $request->import);
        $units  = $this->susunUnit($import->id);

        if ($request->filled('manual_id')) {
            $units = array_values(array_filter($units, fn ($u) => $u['manual_id'] === $request->manual_id));
        }
        abort_if(empty($units), 404, 'Tidak ada unit dengan pemesanan kaos / ATK pada import ini.');

        return view('ordermanual::order-manual.modul.tanda-terima-pasif-cetak', [
            'import' => $import,
            'units'  => $units,
            'edisi'  => strtoupper(trim((string) $request->input('edisi'))),
            // kop surat yang sama dengan Purchase Request: storage/app/ttd/kop.png (bila ada)
            'kop'    => class_exists(\App\Modules\Pengadaan\Services\DokumenCetak::class)
                ? \App\Modules\Pengadaan\Services\DokumenCetak::dataUri(\App\Modules\Pengadaan\Services\DokumenCetak::kopPath())
                : null,
        ]);
    }

    /** Satu elemen per unit yang punya rincian murid kaos/ATK. */
    private function susunUnit(int $importId): array
    {
        $rows = DB::table('manual_pasif_kaos_detail')->where('import_id', $importId)->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return [];
        }

        $memo = ManualModulOrder::whereIn('manual_id', $rows->pluck('manual_id')->unique()->all())
            ->get(['manual_id', 'billing_last_name', 'order_id'])
            ->groupBy('manual_id');
        $cab = $memo->map(fn ($g) => trim((string) $g->first()->billing_last_name));
        // Operasional = Shipping Method dari biMBA Shop (bila order Shop sudah masuk); default DRIVER.
        $semuaId = $memo->map(fn ($g) => trim((string) $g->pluck('order_id')->filter(fn ($v) => trim((string) $v) !== '')->first()))->filter()->values()->all();
        $metode = [];
        if ($semuaId) {
            foreach (\App\Modules\Import\Models\BimbashopOrder::query()
                ->whereIn('order_id', $semuaId)->whereNotNull('shipping_method')->where('shipping_method', '!=', '')
                ->get(['order_id', 'shipping_method']) as $o) {
                $metode[(string) $o->order_id] ??= trim((string) $o->shipping_method);
            }
        }
        // ID pesanan biMBA Shop: terisi setelah "Cocokkan Order Shop" di Order Pasif
        $idShop = $memo->map(fn ($g) => trim((string) $g->pluck('order_id')->filter(fn ($v) => trim((string) $v) !== '')->first()));

        // Jumlah di Excel = SET; tanda terima memakai PAKET = set / isi produk (isi biMBA Shop di Produk Master).
        $isiKode = $this->petaIsi($rows);

        $hasil = [];
        foreach ($rows->groupBy('manual_id') as $manualId => $murid) {
            $total = [];
            $daftar = [];
            foreach ($murid as $m) {
                $item = [];
                foreach (json_decode((string) $m->rincian, true) ?: [] as $r) {
                    $kode = (string) ($r['kode'] ?? '');
                    $qty  = (int) ($r['qty'] ?? 0);
                    if ($kode === '' || $qty <= 0) {
                        continue;
                    }
                    $item[$kode] = ($item[$kode] ?? 0) + $qty;
                }
                $rumus   = self::rumusMurid($item);
                // set -> paket (per murid), lalu total unit dijumlah dari paket
                foreach ($item as $kode => $qty) {
                    $paket       = round($qty / ($isiKode[strtoupper($kode)] ?? 1), 2);
                    $item[$kode] = $paket;
                    $total[$kode] = round(($total[$kode] ?? 0) + $paket, 2);
                }
                $majalah = self::jumlahMajalah($rumus, $item);
                if ($majalah > 0) {
                    $item['MAJALAH'] = $majalah;
                    $total['MAJALAH'] = ($total['MAJALAH'] ?? 0) + $majalah;
                }
                $daftar[] = [
                    'no_kw'      => (string) $m->no_kw,
                    'tgl_bayar'  => $m->tgl_bayar ? date('d/m/Y', strtotime($m->tgl_bayar)) : '',
                    'nim'        => (string) $m->nim,
                    'nama_murid' => (string) $m->nama_murid,
                    'item'       => $item,
                ];
            }
            $hasil[] = [
                'manual_id' => (string) $manualId,
                'unit'      => (string) $murid->first()->nama_unit,
                'no_cab'    => $cab[$manualId] ?? '',
                'id_shop'   => $idShop[$manualId] ?? '',
                'operasional' => ($metode[$idShop[$manualId] ?? ''] ?? '') !== '' ? $metode[$idShop[$manualId]] : 'DRIVER',
                'murid'     => $daftar,
                'total'     => $total,
            ];
        }

        usort($hasil, fn ($a, $b) => strcasecmp($a['unit'], $b['unit']));

        return $hasil;
    }

    /** isi per kode barang (huruf besar) dari Produk Master; kode yang tidak ditemukan dianggap isi 1. */
    private function petaIsi($rows): array
    {
        $kode = [];
        foreach ($rows as $r) {
            foreach (json_decode((string) $r->rincian, true) ?: [] as $x) {
                if (! empty($x['kode'])) {
                    $kode[(string) $x['kode']] = true;
                }
            }
        }
        $kode = array_keys($kode);
        $peta = [];
        if ($kode) {
            $list = Product::query()->where(function ($q) use ($kode) {
                $q->whereIn('label', $kode)->orWhereIn('sku', $kode)->orWhereIn('kode', $kode);
            })->get(['label', 'sku', 'kode', 'isi']);
            foreach ($list as $p) {
                $isi = (int) $p->isi > 0 ? (int) $p->isi : 1;
                foreach ([$p->label, $p->sku, $p->kode] as $k) {
                    $k = strtoupper(trim((string) $k));
                    if ($k !== '' && ! isset($peta[$k])) {
                        $peta[$k] = $isi;
                    }
                }
            }
        }

        return $peta;
    }

    /** Kode kaos ukuran: KAS, KAM, KAL, KAXL, KAXXL, KAXXXL (+ akhiran angka = lengan panjang, mis. KAM01). */
    public static function kodeKaos(string $kode): bool
    {
        return (bool) preg_match('/^KA(S|M|L|XL|XXL|XXXL)\d*$/i', $kode);
    }

    public static function kaosPanjang(string $kode): bool
    {
        return (bool) preg_match('/^KA(S|M|L|XL|XXL|XXXL)\d+$/i', $kode);
    }
}