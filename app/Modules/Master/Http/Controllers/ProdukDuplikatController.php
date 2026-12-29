<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Cek & bersihkan produk duplikat (SKU/Label sama).
 *
 * Aturan aman:
 *  - Produk hanya dihapus bila TIDAK dipakai di tabel mana pun (kolom product_id / produk_id),
 *    kecuali tabel `items` (baris Item pasangan produk itu ikut dihapus, karena memang duplikat juga).
 *  - Grup bernama SAMA: satu baris disimpan (yang dipakai / satuannya terisi / ID terbaru), sisanya boleh dihapus.
 *  - Grup bernama BEDA (SKU bentrok antar produk berbeda): hanya baris yang sudah disembunyikan
 *    (item_dihapus_pada terisi) yang boleh dihapus; sisanya diputuskan manual.
 */
class ProdukDuplikatController extends Controller
{
    /** [tabel, kolom] semua tabel yang punya kolom product_id / produk_id (selain products). */
    private function tabelReferensi(): array
    {
        $rows = DB::select("
            SELECT c.TABLE_NAME AS t, c.COLUMN_NAME AS k
            FROM information_schema.COLUMNS c
            JOIN information_schema.TABLES tb
              ON tb.TABLE_SCHEMA = c.TABLE_SCHEMA AND tb.TABLE_NAME = c.TABLE_NAME AND tb.TABLE_TYPE = 'BASE TABLE'
            WHERE c.TABLE_SCHEMA = DATABASE()
              AND c.COLUMN_NAME IN ('product_id', 'produk_id')
              AND c.TABLE_NAME <> 'products'
        ");

        return collect($rows)->map(fn ($r) => [$r->t, $r->k])->all();
    }

    /** @return array<int, array<string,int>>  id produk => [tabel => jumlah baris] */
    private function pakai(array $ids): array
    {
        $hasil = [];
        foreach ($this->tabelReferensi() as [$tabel, $kolom]) {
            $baris = DB::table($tabel)->whereIn($kolom, $ids)
                ->select($kolom . ' as pid', DB::raw('COUNT(*) as n'))
                ->groupBy($kolom)->get();
            foreach ($baris as $b) {
                $hasil[(int) $b->pid][$tabel] = ($hasil[(int) $b->pid][$tabel] ?? 0) + (int) $b->n;
            }
        }
        return $hasil;
    }

    private function kunci($p): string
    {
        $k = trim((string) ($p->sku ?? ''));
        if ($k === '') {
            $k = trim((string) ($p->label ?? ''));
        }
        return mb_strtoupper($k);
    }

    private function namaNorm($p): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $p->name)));
    }

    /** pemakaian selain tabel items */
    private function lain(array $pakaiProduk): array
    {
        unset($pakaiProduk['items']);
        return $pakaiProduk;
    }

    /**
     * Susun rencana per grup.
     * @return array{grup:\Illuminate\Support\Collection, pakai:array, rencana:array, tanpaSku:int}
     */
    private function susun(): array
    {
        $semua = Product::orderBy('id')->get();

        $grup = $semua->filter(fn ($p) => $this->kunci($p) !== '')
            ->groupBy(fn ($p) => $this->kunci($p))
            ->filter(fn ($g) => $g->count() > 1);

        $ids   = $grup->flatten()->pluck('id')->map(fn ($i) => (int) $i)->all();
        $pakai = $ids ? $this->pakai($ids) : [];

        $rencana = [];   // kode => ['namaSama'=>bool,'simpan'=>id|null,'hapus'=>[id],'manual'=>bool]
        foreach ($grup as $kode => $baris) {
            $namaSama = $baris->map(fn ($p) => $this->namaNorm($p))->unique()->count() === 1;
            $lainPakai = fn ($p) => $this->lain($pakai[(int) $p->id] ?? []);

            if ($namaSama) {
                // yang disimpan: paling banyak dipakai (selain items) -> satuan terisi -> ID terbaru
                $urut = $baris->sort(function ($a, $b) use ($lainPakai) {
                    $ra = array_sum($lainPakai($a)); $rb = array_sum($lainPakai($b));
                    if ($ra !== $rb) return $rb <=> $ra;
                    $sa = trim((string) $a->satuan) !== '' ? 1 : 0; $sb = trim((string) $b->satuan) !== '' ? 1 : 0;
                    if ($sa !== $sb) return $sb <=> $sa;
                    return $b->id <=> $a->id;
                })->values();

                $simpan = $urut->first();
                $hapus  = []; $manual = false;
                foreach ($urut->slice(1) as $p) {
                    if ($lainPakai($p)) { $manual = true; continue; }
                    $hapus[] = (int) $p->id;
                }
                $rencana[$kode] = ['namaSama' => true, 'simpan' => (int) $simpan->id, 'hapus' => $hapus, 'manual' => $manual];
            } else {
                // SKU bentrok antar produk berbeda: hanya baris tersembunyi (item sudah dihapus) yang boleh dihapus
                $hapus = []; 
                foreach ($baris as $p) {
                    if ($p->item_dihapus_pada !== null && ! $lainPakai($p)) {
                        $hapus[] = (int) $p->id;
                    }
                }
                $tersisa = $baris->count() - count($hapus);
                $rencana[$kode] = ['namaSama' => false, 'simpan' => null, 'hapus' => $tersisa >= 1 ? $hapus : [], 'manual' => $tersisa > 1];
            }
        }

        return [
            'grup'     => $grup,
            'pakai'    => $pakai,
            'rencana'  => $rencana,
            'tanpaSku' => $semua->filter(fn ($p) => $this->kunci($p) === '')->count(),
        ];
    }

    public function index()
    {
        $d = $this->susun();
        $d['totalHapus'] = collect($d['rencana'])->sum(fn ($r) => count($r['hapus']));

        return view('master::products.duplikat', $d);
    }

    /** Hapus satu produk (hanya bila masuk rencana aman). */
    public function hapus($id)
    {
        $d = $this->susun();
        foreach ($d['rencana'] as $kode => $r) {
            if (in_array((int) $id, $r['hapus'], true)) {
                $nama = Product::find($id)?->name;
                $this->hapusAman([(int) $id]);
                return back()->with('success', 'Duplikat "' . $nama . '" (ID ' . $id . ') dihapus. Produk lain dengan SKU ' . $kode . ' tetap ada.');
            }
        }

        return back()->with('error', 'Tidak dihapus: produk ini bukan duplikat yang aman dihapus (masih dipakai, atau perlu keputusan manual).');
    }

    /** Hapus semua duplikat yang aman sekaligus. */
    public function hapusSemua()
    {
        $d   = $this->susun();
        $ids = collect($d['rencana'])->flatMap(fn ($r) => $r['hapus'])->map(fn ($i) => (int) $i)->all();

        if (! $ids) {
            return back()->with('error', 'Tidak ada duplikat yang aman dihapus.');
        }

        $this->hapusAman($ids);

        return back()->with('success', count($ids) . ' produk duplikat dihapus. Satu produk per SKU tetap disimpan.');
    }

    private function hapusAman(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            DB::table('items')->whereIn('product_id', $ids)->delete();
            Product::whereIn('id', $ids)->delete();
        });
    }
}
