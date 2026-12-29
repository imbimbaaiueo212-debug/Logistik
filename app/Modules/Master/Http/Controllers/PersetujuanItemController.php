<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\Item;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Persetujuan Item baru (khusus admin), per WADAH (Tanggal Rilis yang sama): satu bukti, satu kali klik "Setujui Semua".
 * Setelah disetujui: produk masuk Rekap Produk Master dengan Harga Beli yang disetujui, Harga Jual dihitung rumus bawaan.
 * Produk baru TIDAK lewat Quotation (Quotation hanya untuk penyesuaian harga produk yang sudah punya harga).
 */
class PersetujuanItemController extends Controller
{
    private const SQL_TGL = 'DATE(COALESCE(tanggal_rilis, created_at))';

    private function pastikanAktif(): void
    {
        abort_unless(Item::persetujuanAktif(), 404, 'Kolom persetujuan belum ada di database. Jalankan file SQL persetujuan Item dulu.');
    }

    /** Daftar wadah untuk satu tab (menunggu | ditolak | disetujui). */
    private function daftarWadah(string $tab)
    {
        $beda = Item::wadahAktif()
            ? "SUM(persetujuan = 'menunggu' AND harga_bukti IS NOT NULL AND ABS(COALESCE(harga_beli_awal, 0) - harga_bukti) > 0.5) AS beda,
               SUM(persetujuan = 'menunggu' AND harga_bukti IS NULL) AS kosong"
            : '0 AS beda, 0 AS kosong';
        $q = Item::query()->selectRaw(
            self::SQL_TGL . " AS tgl, COUNT(*) AS total,
             SUM(persetujuan = 'menunggu') AS menunggu, SUM(persetujuan = 'ditolak') AS ditolak,
             SUM(persetujuan = 'disetujui' AND diputuskan_pada IS NOT NULL) AS disetujui,
             MAX(diputuskan_pada) AS terakhir, {$beda}"
        )->groupBy('tgl');

        return match ($tab) {
            'ditolak'   => $q->havingRaw('SUM(persetujuan = \'ditolak\') > 0')->orderByDesc('tgl')->get(),
            'disetujui' => $q->havingRaw('SUM(persetujuan = \'disetujui\' AND diputuskan_pada IS NOT NULL) > 0')->orderByDesc('terakhir')->limit(100)->get(),
            default     => $q->havingRaw('SUM(persetujuan = \'menunggu\') > 0')->orderByDesc('tgl')->get(),
        };
    }

    /** Jumlah usulan Update Item (MOQ, Ukuran, Halaman dari supplier) per status. */
    private function usulanHitung(): array
    {
        $h = ['menunggu' => 0, 'ditolak' => 0, 'disetujui' => 0];
        if (\App\Modules\Master\Models\ItemUpdateUsulan::tersedia()) {
            foreach (\App\Modules\Master\Models\ItemUpdateUsulan::selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status') as $k => $n) {
                $h[$k] = (int) $n;
            }
        }

        return $h;
    }

    private function hitungTab(): array
    {
        $u = $this->usulanHitung();

        return [
            'menunggu' => Item::where('persetujuan', 'menunggu')->count() + $u['menunggu'],
            'ditolak'  => Item::where('persetujuan', 'ditolak')->count() + $u['ditolak'],
        ];
    }

    public function index(Request $request)
    {
        if (! Item::persetujuanAktif()) {
            return view('master::persetujuan_item.index', ['aktif' => false, 'tab' => 'menunggu', 'wadah' => collect(), 'hitung' => [], 'buktiWadah' => []]);
        }
        $tab = in_array($request->input('tab'), ['menunggu', 'ditolak', 'disetujui'], true) ? $request->input('tab') : 'menunggu';

        return view('master::persetujuan_item.index', [
            'aktif' => true, 'tab' => $tab, 'wadah' => $this->daftarWadah($tab), 'hitung' => $this->hitungTab(), 'buktiWadah' => Item::buktiWadah(), 'usulan' => $this->usulanHitung()[$tab],
        ]);
    }

    /** Dipanggil berkala: daftar wadah (halaman utama) atau id Item menunggu pada satu wadah (halaman wadah). */
    public function data(Request $request)
    {
        abort_unless(Item::persetujuanAktif(), 404);
        $jumlah = $this->hitungTab();

        if ($request->filled('tgl')) {
            $ids = Item::where('persetujuan', 'menunggu')->whereRaw(self::SQL_TGL . ' = ?', [$request->input('tgl')])->orderBy('id')->pluck('id')->all();

            return response()->json(['ids' => $ids, 'jumlah' => $jumlah]);
        }

        $tab = in_array($request->input('tab'), ['menunggu', 'ditolak', 'disetujui'], true) ? $request->input('tab') : 'menunggu';

        return response()->json([
            'html'   => view('master::persetujuan_item._daftar', ['wadah' => $this->daftarWadah($tab), 'tab' => $tab, 'buktiWadah' => Item::buktiWadah(), 'usulan' => $this->usulanHitung()[$tab]])->render(),
            'jumlah' => $jumlah,
        ]);
    }

    /** Isi satu wadah: Item menunggu (bisa disetujui sekali klik), plus yang sudah ditolak / disetujui. */
    public function rilis(string $tgl)
    {
        $this->pastikanAktif();
        $semua = Item::query()->with('produk:id,isi,harga_beli,harga_jual,role')->whereRaw(self::SQL_TGL . ' = ?', [$tgl])->orderBy('id')->get();
        abort_if($semua->isEmpty(), 404, 'Wadah tidak ditemukan.');

        $menunggu = $semua->where('persetujuan', 'menunggu')->values();

        return view('master::persetujuan_item.rilis', [
            'tgl'          => $tgl,
            'menunggu'     => $menunggu,
            'ditolak'      => $semua->where('persetujuan', 'ditolak')->values(),
            'disetujui'    => $semua->where('persetujuan', 'disetujui')->values(),
            'bukti'        => Item::buktiWadah()[$tgl] ?? null,
            'supplierNama' => Supplier::whereIn('id', $semua->pluck('supplier_id')->filter()->unique())->pluck('nama_supplier', 'id')->all(),
            'perolehan'    => $menunggu->mapWithKeys(fn (Item $i) => [$i->id => $this->pratinjau($i, (float) $i->harga_beli_awal)])->all(),
        ]);
    }

    /** Pengali, pembulatan, isi (dasar harga paket), dan harga jual hasil rumus bawaan untuk satu Item. */
    private function pratinjau(Item $i, float $beli): array
    {
        $isi = max(1, (int) ($i->produk?->isi ?: ($i->isi_jual ?: $i->isi)));

        return [
            'pengali' => Product::pengaliJual($i->jenis, false, $i->pengaliUsulan(), $i->pengaliUsulan()),
            'isi'     => $isi,
            'jual'    => (Item::usulanAktif() && $i->harga_jual_usulan !== null) ? (float) $i->harga_jual_usulan : ($beli > 0 ? $i->jualDariRumus($beli, $isi) : 0),
        ];
    }

    /** SETUJUI SEMUA Item menunggu dalam satu wadah, sekali klik. Semua atau tidak sama sekali. */
    public function setujuiWadah(Request $request, string $tgl)
    {
        $this->pastikanAktif();
        $items = Item::whereRaw(self::SQL_TGL . ' = ?', [$tgl])->where('persetujuan', 'menunggu')->orderBy('id')->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada Item yang menunggu di wadah ini.');
        }
        if ($kurang = $this->dataKurang($items)) {
            return back()->with('error', $this->pesanKurang($kurang));
        }
        if (Item::wadahAktif() && ! isset(Item::buktiWadah()[$tgl])) {
            return back()->with('error', 'Wadah ini belum punya bukti. Upload bukti dulu lewat menu Item, lalu setujui.');
        }

        $harga = (array) $request->input('harga_beli', []);
        $role = (array) $request->input('role', []);
        $salah = [];
        $beda = [];
        foreach ($items as $it) {
            $beli = (float) ($harga[$it->id] ?? 0);
            if ($beli <= 0) {
                $salah[] = $it->name . ': Harga Beli wajib diisi dan harus lebih dari 0.';
            } elseif ($it->harga_bukti !== null && abs($beli - (float) $it->harga_bukti) > 0.5) {
                $beda[] = $it->name . ' (diketik Rp ' . number_format($beli, 0, ',', '.') . ', di bukti Rp ' . number_format((float) $it->harga_bukti, 0, ',', '.') . ')';
            }
        }
        if ($salah) {
            return back()->withInput()->with('error', implode(' | ', $salah));
        }
        if ($beda && ! $request->boolean('konfirmasi_beda')) {
            return back()->withInput()->with('error', 'Harga berbeda dari bukti: ' . implode('; ', $beda) . '. Cek ulang, atau setujui dan konfirmasi bahwa harga sudah benar.');
        }

        try {
            DB::transaction(function () use ($items, $harga, $role) {
                foreach ($items as $it) {
                    $this->setujuiSatu($it->id, (float) $harga[$it->id], (string) ($role[$it->id] ?? ''));
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage() . ' Tidak ada Item yang disetujui.');
        }
        Cache::forget('sidebar_lencana_v2');

        return redirect()->route('persetujuan-item.index')->with('success', $items->count() . ' Item wadah ' . \Carbon\Carbon::parse($tgl)->format('d/m/Y') . ' disetujui dan sudah masuk ke Rekap Produk Master.');
    }

    /** Data wajib Item yang masih kosong (berat, isi, satuan jual). Item yang belum lengkap tidak boleh disetujui maupun ditolak. */
    private function dataKurang($items): array
    {
        $kurang = [];
        foreach ($items as $it) {
            $k = [];
            if ((float) $it->berat_satuan <= 0) { $k[] = 'Berat Satuan'; }
            if ((float) $it->berat_paket <= 0) { $k[] = 'Berat Paket'; }
            if ((int) ($it->isi_jual ?: $it->isi) <= 0) { $k[] = 'Isi'; }
            if (blank($it->satuan_jual)) { $k[] = 'Satuan Jual'; }
            if ($k) { $kurang[] = $it->name . ' (' . implode(', ', $k) . ')'; }
        }

        return $kurang;
    }

    private function pesanKurang(array $kurang): string
    {
        return 'Data Item belum lengkap, belum bisa disetujui atau ditolak: ' . implode('; ', array_slice($kurang, 0, 5)) . (count($kurang) > 5 ? '; ...' : '') . '. Lengkapi dulu di kolom yang bertanda merah.';
    }

    /** KEPUTUSAN per Item (centang atau silang), satu kali submit. Semua Item menunggu harus dipilih; semua atau tidak sama sekali. */
    public function keputusan(Request $request, string $tgl)
    {
        $this->pastikanAktif();
        $items = Item::whereRaw(self::SQL_TGL . ' = ?', [$tgl])->where('persetujuan', 'menunggu')->orderBy('id')->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada Item yang menunggu di wadah ini.');
        }
        if ($kurang = $this->dataKurang($items)) {
            return back()->withInput()->with('error', $this->pesanKurang($kurang));
        }
        $pilih = (array) $request->input('keputusan', []);
        $harga = (array) $request->input('harga_beli', []);
        $role = (array) $request->input('role', []);

        $belum = $items->filter(fn ($it) => ! in_array($pilih[$it->id] ?? '', ['acc', 'tolak'], true));
        if ($belum->isNotEmpty()) {
            return back()->withInput()->with('error', 'Masih ' . $belum->count() . ' Item belum dipilih ✓ atau ✗: ' . $belum->pluck('name')->take(5)->implode(', ') . ($belum->count() > 5 ? ', ...' : '') . '.');
        }

        $acc = $items->filter(fn ($it) => $pilih[$it->id] === 'acc');
        $tolak = $items->filter(fn ($it) => $pilih[$it->id] === 'tolak');

        if ($acc->isNotEmpty() && Item::wadahAktif() && ! isset(Item::buktiWadah()[$tgl])) {
            return back()->withInput()->with('error', 'Wadah ini belum punya bukti. Upload bukti dulu lewat menu Item, lalu setujui.');
        }
        $catatan = trim((string) $request->input('catatan'));
        if ($tolak->isNotEmpty() && mb_strlen($catatan) < 5) {
            return back()->withInput()->with('error', 'Ada Item yang ditolak: alasan penolakan wajib diisi (minimal 5 karakter).');
        }

        $salah = [];
        $beda = [];
        foreach ($acc as $it) {
            $beli = (float) ($harga[$it->id] ?? 0);
            if ($beli <= 0) {
                $salah[] = $it->name . ': Harga Beli wajib diisi dan harus lebih dari 0.';
            } elseif ($it->harga_bukti !== null && abs($beli - (float) $it->harga_bukti) > 0.5) {
                $beda[] = $it->name . ' (diketik Rp ' . number_format($beli, 0, ',', '.') . ', di bukti Rp ' . number_format((float) $it->harga_bukti, 0, ',', '.') . ')';
            }
        }
        if ($salah) {
            return back()->withInput()->with('error', implode(' | ', $salah));
        }
        if ($beda && ! $request->boolean('konfirmasi_beda')) {
            return back()->withInput()->with('error', 'Harga berbeda dari bukti: ' . implode('; ', $beda) . '. Cek ulang, atau submit lagi dan konfirmasi bahwa harga sudah benar.');
        }

        try {
            DB::transaction(function () use ($acc, $tolak, $harga, $role, $catatan) {
                foreach ($acc as $it) {
                    $this->setujuiSatu($it->id, (float) $harga[$it->id], (string) ($role[$it->id] ?? ''));
                }
                foreach ($tolak as $it) {
                    $this->tolakSatu($it->id, $catatan);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage() . ' Tidak ada keputusan yang tersimpan.');
        }
        Cache::forget('sidebar_lencana_v2');

        return redirect()->route('persetujuan-item.index', $acc->isEmpty() ? ['tab' => 'ditolak'] : [])
            ->with('success', 'Keputusan wadah ' . \Carbon\Carbon::parse($tgl)->format('d/m/Y') . ' tersimpan: ' . $acc->count() . ' Item disetujui (masuk Rekap Produk Master), ' . $tolak->count() . ' ditolak.');
    }

    /** TOLAK SEMUA Item menunggu dalam satu wadah (alasan satu kali). */
    public function tolakWadah(Request $request, string $tgl)
    {
        $this->pastikanAktif();
        $request->validate(['catatan' => ['required', 'string', 'min:5', 'max:500']], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);
        $items = Item::whereRaw(self::SQL_TGL . ' = ?', [$tgl])->where('persetujuan', 'menunggu')->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada Item yang menunggu di wadah ini.');
        }
        if ($kurang = $this->dataKurang($items)) {
            return back()->with('error', $this->pesanKurang($kurang));
        }
        DB::transaction(function () use ($items, $request) {
            foreach ($items as $it) {
                $this->tolakSatu($it->id, (string) $request->input('catatan'));
            }
        });
        Cache::forget('sidebar_lencana_v2');

        return redirect()->route('persetujuan-item.index', ['tab' => 'ditolak'])->with('success', $items->count() . ' Item wadah ' . \Carbon\Carbon::parse($tgl)->format('d/m/Y') . ' ditolak. Pembuat bisa memperbaikinya lalu mengajukan ulang.');
    }

    /** Setujui satu Item (per Item, dipakai juga oleh Setujui Semua). */
    public function setujui(Request $request, int $id)
    {
        $this->pastikanAktif();
        $data = $request->validate([
            'harga_beli' => ['required', 'numeric', 'gt:0'],
            'role'       => ['nullable', 'string', 'max:100'],
        ], [
            'harga_beli.required' => 'Harga Beli wajib diisi sebelum disetujui.',
            'harga_beli.gt'       => 'Harga Beli harus lebih dari 0.',
        ]);

        if ($kurang = $this->dataKurang(Item::where('id', $id)->get())) {
            return back()->with('error', $this->pesanKurang($kurang));
        }
        try {
            $nama = DB::transaction(fn () => $this->setujuiSatu($id, (float) $data['harga_beli'], (string) ($data['role'] ?? '')));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        Cache::forget('sidebar_lencana_v2');

        return back()->with('success', 'Item <b>' . e($nama) . '</b> disetujui dan sudah masuk ke Rekap Produk Master.');
    }

    /** Tolak satu Item dari halaman wadah. */
    public function tolak(Request $request, int $id)
    {
        $this->pastikanAktif();
        $request->validate(['catatan' => ['required', 'string', 'min:5', 'max:500']], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        if ($kurang = $this->dataKurang(Item::where('id', $id)->get())) {
            return back()->with('error', $this->pesanKurang($kurang));
        }
        try {
            $nama = DB::transaction(fn () => $this->tolakSatu($id, (string) $request->input('catatan')));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        Cache::forget('sidebar_lencana_v2');

        return back()->with('success', 'Item <b>' . e($nama) . '</b> ditolak. Pembuat bisa memperbaikinya lalu mengajukan ulang.');
    }

    /** Inti persetujuan satu Item (harus dipanggil di dalam transaksi). Mengembalikan nama Item. */
    private function setujuiSatu(int $id, float $beli, string $role): string
    {
        $item = Item::lockForUpdate()->findOrFail($id);
        if ($item->persetujuan !== 'menunggu') {
            throw new \RuntimeException('Item ' . $item->name . ' sudah diputuskan.');
        }
        $adaBukti = Item::wadahAktif()
            ? isset(Item::buktiWadah()[$item->tanggal_wadah]) || (bool) $item->bukti_path
            : (! Item::buktiAktif() || (bool) $item->bukti_path);
        if (! $adaBukti) {
            throw new \RuntimeException('Wadah Tgl Rilis ' . \Carbon\Carbon::parse($item->tanggal_wadah)->format('d/m/Y') . ' belum punya bukti. Upload bukti lewat menu Item dulu.');
        }
        $produk = $item->product_id ? Product::lockForUpdate()->find($item->product_id) : null;
        if (! $produk) {
            throw new \RuntimeException('Produk untuk Item ' . $item->name . ' tidak ditemukan di Rekap.');
        }
        $isi = max(1, (int) $produk->isi);

        $produk->harga_beli = $beli;
        $usulan = Item::usulanAktif() && $item->harga_jual_usulan !== null ? (float) $item->harga_jual_usulan : null;
        $produk->harga_jual = $usulan ?? $item->jualDariRumus($beli, $isi);   // usulan manual dari tabel Item, kalau tidak rumus bawaan (bulat 1.000)
        $role = trim($role);
        if ($role !== '') {
            $produk->role = $role;
        }
        $produk->forceFill(['harga_diubah_pada' => now()]);
        if (Schema::hasColumn('products', 'belum_acc')) {
            $produk->forceFill(['belum_acc' => false]);   // resmi masuk Rekap Produk Master
        }
        $produk->save();

        // harga supplier di relasi mengikuti Harga Beli yang disetujui
        if ($item->supplier_id) {
            DB::table('product_supplier')->where('supplier_id', $item->supplier_id)->where('product_id', $produk->id)->update(['price' => $beli]);
        }

        // tanpa event Item (supaya ItemSync tidak menimpa apa pun)
        DB::table('items')->where('id', $item->id)->update([
            'persetujuan' => 'disetujui', 'harga_beli_awal' => $beli, 'catatan_persetujuan' => null,
            'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now(),
        ]);

        return (string) $item->name;
    }

    /** Inti penolakan satu Item (di dalam transaksi). Mengembalikan nama Item. */
    private function tolakSatu(int $id, string $catatan): string
    {
        $item = Item::lockForUpdate()->findOrFail($id);
        if ($item->persetujuan !== 'menunggu') {
            throw new \RuntimeException('Item ' . $item->name . ' sudah diputuskan.');
        }
        // lepas dari supplier selama ditolak; saat diajukan ulang, supplier didaftarkan lagi
        if ($item->supplier_id && $item->product_id) {
            DB::table('product_supplier')->where('supplier_id', $item->supplier_id)->where('product_id', $item->product_id)->delete();
        }
        DB::table('items')->where('id', $item->id)->update([
            'persetujuan' => 'ditolak', 'catatan_persetujuan' => $catatan,
            'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now(),
        ]);

        return (string) $item->name;
    }
}
