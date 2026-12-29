<?php

namespace App\Modules\Souvenir\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Souvenir\Exports\SouvenirExport;
use App\Modules\Souvenir\Models\SouvenirAkses;
use App\Modules\Souvenir\Models\SouvenirItem;
use App\Modules\Souvenir\Models\SouvenirPeriode;
use App\Modules\Souvenir\Models\SouvenirSerahTerima;
use App\Modules\Souvenir\Services\SouvenirSerah;
use App\Modules\Souvenir\Services\SouvenirSumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Rekap & transaksi serah terima souvenir untuk Unit Aktif yang dititipkan di Stokis.
 * Satu "periode" = satu daftar souvenir (mis. KLD27). Setiap unit punya jumlah souvenir dan stokis penitipnya;
 * serah terima dicatat per transaksi (bisa sebagian, bisa dibatalkan) dan jumlahnya dihitung ulang dari transaksi.
 */
class SouvenirController extends Controller
{
    private function periodeAktif(Request $request): ?SouvenirPeriode
    {
        return $request->filled('periode')
            ? SouvenirPeriode::find((int) $request->periode)
            : SouvenirPeriode::orderByDesc('id')->first();
    }

    /** Rekap per stokis untuk satu periode. */
    private function rekapStokis(int $periodeId)
    {
        return SouvenirItem::where('periode_id', $periodeId)
            ->selectRaw('kode_stokis, MAX(nama_stokis) as nama_stokis, COUNT(*) as unit, SUM(qty) as qty, SUM(qty_diserahkan) as diserahkan,
                         SUM(CASE WHEN qty_diserahkan >= qty THEN 1 ELSE 0 END) as unit_selesai,
                         SUM(CASE WHEN qty_diserahkan > 0 AND qty_diserahkan < qty THEN 1 ELSE 0 END) as unit_sebagian')
            ->groupBy('kode_stokis')
            ->orderBy('nama_stokis')
            ->get();
    }

    // ------------------------------------------------------------------ REKAP
    public function index(Request $request)
    {
        $periodes = SouvenirPeriode::orderByDesc('id')->get();
        $periode  = $this->periodeAktif($request);
        $rekap    = $periode ? $this->rekapStokis($periode->id) : collect();

        $total = [
            'stokis'     => $rekap->count(),
            'unit'       => (int) $rekap->sum('unit'),
            'qty'        => (int) $rekap->sum('qty'),
            'diserahkan' => (int) $rekap->sum('diserahkan'),
            'selesai'    => (int) $rekap->sum('unit_selesai'),
        ];

        return view('souvenir::index', compact('periodes', 'periode', 'rekap', 'total'));
    }

    // ------------------------------------------------------------------ SINKRON DARI REKAP UNIT AKTIF
    public function sinkronForm(Request $request, SouvenirSumber $sumber)
    {
        $kelompok = strtoupper((string) $request->query('kelompok', 'YPAI'));
        $data = null;
        $perStokis = collect();

        if ($request->boolean('lihat')) {
            try {
                $data = $sumber->ambil($kelompok, $request->boolean('segarkan'));
            } catch (\Throwable $e) {
                return back()->with('error', 'Rekap Unit Aktif belum bisa dibaca: ' . $e->getMessage());
            }
            $perStokis = collect($data['unit'])->groupBy('kode_stokis')->map(fn ($g) => [
                'nama' => $g[0]['nama_stokis'], 'unit' => $g->count(), 'qty' => $g->count() * SouvenirSumber::QTY_PER_UNIT,
            ])->sortBy('nama');
        }

        // Pemeriksaan: cari unit untuk melihat alasan stokisnya
        $cari  = trim((string) $request->query('cari'));
        $hasilCari = collect();
        if ($data && $cari !== '') {
            $kata = mb_strtolower($cari);
            $hasilCari = collect($data['unit'])->filter(fn ($u) => str_contains(mb_strtolower($u['nama_unit'] . ' ' . $u['no_cab'] . ' ' . $u['id_record'] . ' ' . $u['nama_stokis'] . ' ' . $u['kode_stokis']), $kata))->take(80);
        }

        return view('souvenir::sinkron', [
            'periodes'  => SouvenirPeriode::orderByDesc('id')->get(),
            'kelompok'  => $kelompok,
            'data'      => $data,
            'perStokis' => $perStokis,
            'cari'      => $cari,
            'hasilCari' => $hasilCari,
        ]);
    }

    public function sinkronSimpan(Request $request, SouvenirSumber $sumber)
    {
        $data = $request->validate([
            'periode_id'    => ['nullable', 'integer', 'exists:souvenir_periodes,id'],
            'nama'          => ['required_without:periode_id', 'nullable', 'string', 'max:150'],
            'edisi'         => ['nullable', 'string', 'max:30'],
            'tanggal_input' => ['nullable', 'date'],
            'kelompok'      => ['required', 'in:YPAI,PUA,SEMUA'],
        ]);

        $unit = $sumber->ambil($data['kelompok'])['unit'];
        if (! $unit) {
            return back()->with('error', 'Rekap Unit Aktif tidak menghasilkan unit satu pun.');
        }

        $periode = ! empty($data['periode_id'])
            ? SouvenirPeriode::findOrFail($data['periode_id'])
            : SouvenirPeriode::create([
                'nama'          => $data['nama'],
                'edisi'         => $data['edisi'] ?? null,
                'tanggal_input' => $data['tanggal_input'] ?? now()->toDateString(),
                'created_by'    => Auth::id(),
            ]);

        $hasil = $sumber->simpan($periode, $unit);

        $pesan = "Daftar diambil dari Rekap Unit Aktif: {$hasil['baru']} unit baru, {$hasil['diperbarui']} diperbarui, {$hasil['dikunci']} dilewati (sudah ada serah terima).";
        if ($hasil['tidak_lagi']) {
            $pesan .= " {$hasil['tidak_lagi']} unit di periode ini sudah tidak ada di Rekap Unit Aktif (dibiarkan).";
        }

        return redirect()->route('souvenir.index', ['periode' => $periode->id])->with('success', $pesan);
    }

    public function hapusPeriode(SouvenirPeriode $periode)
    {
        if ($periode->serahTerimas()->whereNull('dibatalkan_at')->exists()) {
            return back()->with('error', 'Periode tidak bisa dihapus karena sudah ada transaksi serah terima. Batalkan transaksinya dulu.');
        }
        $nama = $periode->nama;
        $periode->delete();

        return redirect()->route('souvenir.index')->with('success', "Periode {$nama} dihapus.");
    }

    // ------------------------------------------------------------------ DETAIL STOKIS
    public function stokis(Request $request, string $kode)
    {
        $periode = $this->periodeAktif($request);
        abort_unless($periode, 404);

        $q = SouvenirItem::where('periode_id', $periode->id)->where('kode_stokis', $kode);
        $namaStokis = (clone $q)->value('nama_stokis') ?? $kode;
        abort_if((clone $q)->doesntExist(), 404);

        $ringkas = (clone $q)->selectRaw('COUNT(*) unit, SUM(qty) qty, SUM(qty_diserahkan) diserahkan,
                       SUM(CASE WHEN qty_diserahkan >= qty THEN 1 ELSE 0 END) selesai')->first();

        $status = $request->query('status');
        if ($status === 'belum') {
            $q->where('qty_diserahkan', 0);
        } elseif ($status === 'sebagian') {
            $q->where('qty_diserahkan', '>', 0)->whereColumn('qty_diserahkan', '<', 'qty');
        } elseif ($status === 'selesai') {
            $q->whereColumn('qty_diserahkan', '>=', 'qty');
        }
        if ($cari = trim((string) $request->query('cari'))) {
            $q->where(function ($w) use ($cari) {
                $w->where('nama_unit', 'like', "%{$cari}%")->orWhere('no_cab', 'like', "%{$cari}%")->orWhere('id_record', 'like', "%{$cari}%");
            });
        }

        $items = $q->with(['serahTerimas' => fn ($s) => $s->orderByDesc('id')])->orderBy('nama_unit')->paginate(100)->withQueryString();

        $akses = SouvenirAkses::where('periode_id', $periode->id)->where('kode_stokis', $kode)->first();

        return view('souvenir::stokis', compact('periode', 'kode', 'namaStokis', 'ringkas', 'items', 'status', 'cari', 'akses'));
    }

    // ------------------------------------------------------------------ TRANSAKSI
    public function serah(Request $request, SouvenirSerah $layanan)
    {
        $data = $request->validate([
            'periode_id'  => ['required', 'integer', 'exists:souvenir_periodes,id'],
            'kode_stokis' => ['required', 'string', 'max:30'],
            'item_ids'    => ['required', 'array', 'min:1'],
            'item_ids.*'  => ['integer'],
            'keterangan'  => ['nullable', 'string', 'max:255'],
        ], ['item_ids.required' => 'Pilih minimal satu unit.']);

        $ids = array_map('intval', $data['item_ids']);
        $layanan->validasi($request, $ids);

        $hasil = $layanan->catat($request, (int) $data['periode_id'], $data['kode_stokis'], $ids, $data['keterangan'] ?? null, 'admin', Auth::id());

        if ($hasil['unit'] === 0) {
            return back()->withInput()->with('error', 'Tidak ada yang dicatat: unit terpilih sudah selesai diserahkan atau jumlahnya 0.');
        }

        return redirect()->route('souvenir.stokis', ['kode' => $data['kode_stokis'], 'periode' => $data['periode_id']])
            ->with('success', "Serah terima dicatat: {$hasil['unit']} unit, {$hasil['qty']} souvenir.")
            ->with('batch_baru', $hasil['batch']);
    }

    // ------------------------------------------------------------------ LINK PUBLIK PER STOKIS
    public function aksesSimpan(Request $request)
    {
        $data = $request->validate([
            'periode_id'     => ['required', 'integer', 'exists:souvenir_periodes,id'],
            'kode_stokis'    => ['required', 'string', 'max:30'],
            'pin'            => ['nullable', 'digits_between:4,8'],
            'hapus_pin'      => ['nullable', 'boolean'],
            'berlaku_sampai' => ['nullable', 'date', 'after:today'],
        ], ['pin.digits_between' => 'PIN harus 4 sampai 8 angka.', 'berlaku_sampai.after' => 'Tanggal berlaku harus setelah hari ini.']);

        abort_unless(SouvenirItem::where('periode_id', $data['periode_id'])->where('kode_stokis', $data['kode_stokis'])->exists(), 404);

        $akses = SouvenirAkses::firstOrNew(['periode_id' => $data['periode_id'], 'kode_stokis' => $data['kode_stokis']]);
        if (! $akses->exists) {
            $akses->token      = Str::random(48);
            $akses->dibuat_oleh = Auth::id();
        }
        $akses->aktif          = true;
        $akses->berlaku_sampai = $data['berlaku_sampai'] ?? null;
        if (! empty($data['pin'])) {
            $akses->pin_hash = Hash::make($data['pin']);
        } elseif (! empty($data['hapus_pin'])) {
            $akses->pin_hash = null;
        }
        $akses->save();

        return back()->with('success', 'Link stokis disimpan. Salin link di kotak "Link untuk stokis" dan kirim ke stokis.');
    }

    public function aksesGanti(SouvenirAkses $akses)
    {
        $akses->update(['token' => Str::random(48), 'aktif' => true]);

        return back()->with('success', 'Link baru dibuat. Link yang lama tidak bisa dipakai lagi.');
    }

    public function aksesMatikan(SouvenirAkses $akses)
    {
        $akses->update(['aktif' => ! $akses->aktif]);

        return back()->with('success', $akses->aktif ? 'Link diaktifkan lagi.' : 'Link dimatikan. Stokis tidak bisa membukanya.');
    }

    /** Tampilkan foto bukti (hanya untuk yang login). */
    public function foto(SouvenirSerahTerima $transaksi)
    {
        return self::kirimFoto($transaksi);
    }

    public static function kirimFoto(SouvenirSerahTerima $t)
    {
        abort_unless($t->foto_path && Storage::disk('local')->exists($t->foto_path), 404);

        return response()->file(Storage::disk('local')->path($t->foto_path), [
            'Content-Type'           => 'image/jpeg',
            'Cache-Control'          => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function batal(Request $request, SouvenirSerahTerima $transaksi)
    {
        $request->validate(['alasan' => ['nullable', 'string', 'max:255']]);
        $this->batalkan(collect([$transaksi]), $request->alasan);

        return back()->with('success', 'Transaksi dibatalkan, jumlah diserahkan dihitung ulang.');
    }

    public function batalBatch(Request $request, string $batch)
    {
        $request->validate(['alasan' => ['nullable', 'string', 'max:255']]);
        $trx = SouvenirSerahTerima::where('batch', $batch)->whereNull('dibatalkan_at')->get();
        abort_if($trx->isEmpty(), 404);
        $this->batalkan($trx, $request->alasan);

        return back()->with('success', "Seluruh transaksi dalam bukti ini dibatalkan ({$trx->count()} unit).");
    }

    private function batalkan($transaksis, ?string $alasan): void
    {
        DB::transaction(function () use ($transaksis, $alasan) {
            foreach ($transaksis as $t) {
                if ($t->dibatalkan_at) {
                    continue;
                }
                $t->update(['dibatalkan_at' => now(), 'dibatalkan_oleh' => Auth::id(), 'alasan_batal' => $alasan]);
                SouvenirItem::whereKey($t->item_id)->lockForUpdate()->first()?->hitungUlang();
            }
        });
    }

    // ------------------------------------------------------------------ RIWAYAT
    public function riwayat(Request $request)
    {
        $periodes = SouvenirPeriode::orderByDesc('id')->get();
        $periode  = $this->periodeAktif($request);
        abort_unless($periode, 404);

        $q = SouvenirSerahTerima::where('souvenir_serah_terimas.periode_id', $periode->id)
            ->join('souvenir_items as i', 'i.id', '=', 'souvenir_serah_terimas.item_id');
        if ($kode = $request->query('stokis')) {
            $q->where('souvenir_serah_terimas.kode_stokis', $kode);
        }

        $batches = $q->selectRaw('souvenir_serah_terimas.batch, MIN(souvenir_serah_terimas.tgl_serah) tgl, MAX(souvenir_serah_terimas.kode_stokis) kode_stokis,
                MAX(i.nama_stokis) nama_stokis, MAX(souvenir_serah_terimas.penerima) penerima, COUNT(DISTINCT souvenir_serah_terimas.penerima) np, MAX(souvenir_serah_terimas.keterangan) keterangan,
                SUM(CASE WHEN souvenir_serah_terimas.dibatalkan_at IS NULL THEN 1 ELSE 0 END) unit_aktif,
                SUM(CASE WHEN souvenir_serah_terimas.dibatalkan_at IS NULL THEN souvenir_serah_terimas.qty ELSE 0 END) qty_aktif,
                COUNT(*) unit_total, MAX(souvenir_serah_terimas.id) urut')
            ->groupBy('souvenir_serah_terimas.batch')
            ->orderByDesc('urut')
            ->paginate(30)->withQueryString();

        $stokisList = SouvenirItem::where('periode_id', $periode->id)->select('kode_stokis')->selectRaw('MAX(nama_stokis) nama_stokis')
            ->groupBy('kode_stokis')->orderBy('nama_stokis')->get();

        return view('souvenir::riwayat', compact('periodes', 'periode', 'batches', 'stokisList', 'kode'));
    }

    // ------------------------------------------------------------------ CETAK
    /** Daftar penerima souvenir di satu stokis (untuk ditandatangani saat souvenir diambil). */
    public function cetakDaftar(Request $request, string $kode)
    {
        $periode = $this->periodeAktif($request);
        abort_unless($periode, 404);

        $q = SouvenirItem::where('periode_id', $periode->id)->where('kode_stokis', $kode)->orderBy('nama_unit');
        abort_if((clone $q)->doesntExist(), 404);
        if ($request->query('hanya') === 'belum') {
            $q->whereColumn('qty_diserahkan', '<', 'qty');
        }
        // transaksi aktif (tidak dibatalkan) ikut dimuat supaya nama penerima, tanggal, dan tanda tangan tercetak
        $items      = $q->with(['serahTerimas' => fn ($t) => $t->whereNull('dibatalkan_at')->orderBy('tgl_serah')->orderBy('id')])->get();
        $namaStokis = $items->first()->nama_stokis ?? $kode;

        return view('souvenir::cetak-daftar', compact('periode', 'kode', 'namaStokis', 'items'));
    }

    /** Bukti serah terima: satu transaksi (batch) dari tombol "Catat serah terima". */
    public function cetakBukti(string $batch)
    {
        return view('souvenir::cetak-bukti', self::dataBukti($batch) + [
            'fotoUrl' => fn ($t) => route('souvenir.foto', $t),
        ]);
    }

    /** Data untuk halaman bukti; dipakai juga oleh halaman publik (dengan pembatasan stokis). */
    public static function dataBukti(string $batch, ?SouvenirAkses $akses = null): array
    {
        $q = SouvenirSerahTerima::where('batch', $batch);
        if ($akses) {
            $q->where('periode_id', $akses->periode_id)->where('kode_stokis', $akses->kode_stokis);
        }
        $trx = $q->with(['item.periode'])->orderBy('id')->get();
        abort_if($trx->isEmpty(), 404);

        $kepala = $trx->first();
        $aktif  = $trx->whereNull('dibatalkan_at');

        return [
            'trx'      => $trx->sortBy(fn ($t) => $t->item->nama_unit)->values(),
            'kepala'   => $kepala,
            'periode'  => $kepala->item->periode,
            'stokis'   => $kepala->item->nama_stokis,
            'totalQty' => $aktif->sum('qty'),
            'batal'    => $aktif->isEmpty(),
        ];
    }

    // ------------------------------------------------------------------ EXPORT
    public function export(Request $request)
    {
        $periode = $this->periodeAktif($request);
        abort_unless($periode, 404);

        return Excel::download(new SouvenirExport($periode), 'rekap-souvenir-' . Str::slug($periode->nama) . '.xlsx');
    }
}
