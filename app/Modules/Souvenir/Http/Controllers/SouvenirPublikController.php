<?php

namespace App\Modules\Souvenir\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Souvenir\Models\SouvenirAkses;
use App\Modules\Souvenir\Models\SouvenirItem;
use App\Modules\Souvenir\Models\SouvenirSerahTerima;
use App\Modules\Souvenir\Services\SouvenirSerah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Halaman PUBLIK (tanpa login) untuk satu stokis, dibuka lewat link rahasia + PIN opsional.
 * Yang terlihat dan bisa dicatat hanya unit milik stokis pada link itu. Tidak bisa membatalkan transaksi.
 */
class SouvenirPublikController extends Controller
{
    /** Batas tanggal terima ke belakang yang boleh diisi stokis (hari). */
    private const MAKS_HARI_MUNDUR = 14;

    private function akses(string $token): SouvenirAkses
    {
        $akses = strlen($token) >= 40 ? SouvenirAkses::where('token', $token)->first() : null;
        // Link salah / dimatikan / kedaluwarsa: tampil sama (404) supaya tidak bisa ditebak
        abort_unless($akses && $akses->berlaku, 404);

        return $akses;
    }

    private function terbuka(SouvenirAkses $akses): bool
    {
        return ! $akses->pin_hash || session('souvenir_pin_' . $akses->id) === true;
    }

    private function aman($respon)
    {
        return $respon->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function tampil(string $token)
    {
        $akses = $this->akses($token);

        if (! $this->terbuka($akses)) {
            return $this->aman(response()->view('souvenir::publik.pin', ['token' => $token, 'akses' => $akses]));
        }

        $akses->forceFill(['terakhir_dibuka_at' => now()])->save();

        $items = SouvenirItem::where('periode_id', $akses->periode_id)->where('kode_stokis', $akses->kode_stokis)
            ->orderBy('nama_unit')->get();
        $ringkas = [
            'unit'       => $items->count(),
            'qty'        => (int) $items->sum('qty'),
            'diserahkan' => (int) $items->sum('qty_diserahkan'),
            'selesai'    => $items->filter(fn ($i) => $i->qty_diserahkan >= $i->qty)->count(),
        ];

        return $this->aman(response()->view('souvenir::publik.index', [
            'token'      => $token,
            'akses'      => $akses->load('periode'),
            'namaStokis' => $items->first()->nama_stokis ?? $akses->kode_stokis,
            'items'      => $items,
            'ringkas'    => $ringkas,
            'maksMundur' => self::MAKS_HARI_MUNDUR,
        ]));
    }

    public function pin(Request $request, string $token)
    {
        $akses = $this->akses($token);
        $request->validate(['pin' => ['required', 'string', 'max:20']]);

        if ($akses->pin_hash && Hash::check((string) $request->pin, $akses->pin_hash)) {
            session(['souvenir_pin_' . $akses->id => true]);
            $request->session()->regenerate();

            return redirect()->route('souvenir.publik', $token);
        }

        return back()->withErrors(['pin' => 'PIN salah.']);
    }

    public function serah(Request $request, string $token, SouvenirSerah $layanan)
    {
        $akses = $this->akses($token);
        abort_unless($this->terbuka($akses), 403);

        $data = $request->validate([
            'item_ids'   => ['required', 'array', 'min:1', 'max:200'],
            'item_ids.*' => ['integer'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], ['item_ids.required' => 'Pilih minimal satu unit.']);

        // Hanya unit milik stokis ini yang diterima
        $ids = SouvenirItem::where('periode_id', $akses->periode_id)->where('kode_stokis', $akses->kode_stokis)
            ->whereIn('id', array_map('intval', $data['item_ids']))->pluck('id')->all();
        abort_if(count($ids) !== count(array_unique($data['item_ids'])), 403);

        $layanan->validasi($request, $ids, self::MAKS_HARI_MUNDUR, true);

        $hasil = $layanan->catat($request, $akses->periode_id, $akses->kode_stokis, $ids, $data['keterangan'] ?? null, 'publik', null, true);

        if ($hasil['unit'] === 0) {
            return back()->withInput()->with('error', 'Tidak ada yang dicatat: unit terpilih sudah selesai diserahkan.');
        }

        return redirect()->route('souvenir.publik', $token)
            ->with('success', "Serah terima dicatat: {$hasil['unit']} unit, {$hasil['qty']} souvenir.")
            ->with('batch_baru', $hasil['batch']);
    }

    public function bukti(string $token, string $batch)
    {
        $akses = $this->akses($token);
        abort_unless($this->terbuka($akses), 403);

        return $this->aman(response()->view('souvenir::cetak-bukti', SouvenirController::dataBukti($batch, $akses) + [
            'fotoUrl' => fn ($t) => route('souvenir.publik.foto', [$token, $t->id]),
        ]));
    }

    public function foto(string $token, int $id)
    {
        $akses = $this->akses($token);
        abort_unless($this->terbuka($akses), 403);

        $t = SouvenirSerahTerima::where('id', $id)
            ->where('periode_id', $akses->periode_id)->where('kode_stokis', $akses->kode_stokis)->firstOrFail();

        return SouvenirController::kirimFoto($t);
    }
}
