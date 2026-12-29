<?php

namespace App\Modules\Souvenir\Services;

use App\Modules\Souvenir\Models\SouvenirItem;
use App\Modules\Souvenir\Models\SouvenirSerahTerima;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Pencatatan serah terima, dipakai halaman admin (login) dan halaman publik per stokis (link rahasia). */
class SouvenirSerah
{
    /**
     * Validasi isian per unit (tanggal terima, penerima, jumlah, tanda tangan).
     *
     * @param  int[]  $ids
     * @param  int|null  $maxHariMundur  batas tanggal ke belakang (null = tanpa batas)
     */
    public function validasi(Request $request, array $ids, ?int $maxHariMundur = null, bool $wajibMedia = false): void
    {
        $nama  = SouvenirItem::whereIn('id', $ids)->pluck('nama_unit', 'id');
        $rules = [];
        $label = [];
        foreach ($ids as $id) {
            $tgl = ['required', 'date', 'before_or_equal:today'];
            if ($maxHariMundur !== null) {
                $tgl[] = 'after_or_equal:' . now()->subDays($maxHariMundur)->toDateString();
            }
            $rules["tgl.{$id}"]      = $tgl;
            $rules["penerima.{$id}"] = ['required', 'string', 'max:150'];
            $rules["qty.{$id}"]      = ['nullable', 'integer', 'min:0'];
            $rules["ttd.{$id}"]      = ['nullable', 'string', 'max:200000', 'starts_with:data:image/png;base64,'];
            $rules["foto.{$id}"]     = ['nullable', 'string', 'max:1500000', 'starts_with:data:image/jpeg;base64,'];
            if ($wajibMedia) {
                // halaman publik: nama PIC Stokis (diketik) dan foto bukti wajib, dan foto harus JPEG sungguhan
                $rules["pic.{$id}"] = ['required', 'string', 'max:150'];
                $rules["foto.{$id}"] = ['required', 'string', 'max:1500000', 'starts_with:data:image/jpeg;base64,', function ($atribut, $nilai, $gagal) {
                    $bin = base64_decode(substr((string) $nilai, 23), true);
                    $info = $bin !== false ? @getimagesizefromstring($bin) : false;
                    if (! $info || $info[2] !== IMAGETYPE_JPEG) {
                        $gagal('Foto bukti tidak valid, ambil atau pilih foto lagi.');
                    }
                }];
            }
            $u = $nama[$id] ?? ('#' . $id);
            $label["tgl.{$id}"]      = "Tanggal terima {$u}";
            $label["penerima.{$id}"] = "Diterima oleh {$u}";
            $label["qty.{$id}"]      = "Jumlah {$u}";
            $label["ttd.{$id}"]      = "Tanda tangan {$u}";
            $label["pic.{$id}"]      = "PIC Stokis {$u}";
            $label["foto.{$id}"]     = "Foto bukti {$u}";
        }
        $request->validate($rules, [
            'required'        => ':attribute wajib diisi.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
            'after_or_equal'  => ':attribute terlalu lama (maksimal ' . ($maxHariMundur ?? 0) . ' hari ke belakang).',
        ], $label);
    }

    /**
     * Catat serah terima. Hanya unit pada periode + stokis yang ditentukan yang diproses.
     *
     * @return array{batch:string, unit:int, qty:int}
     */
    public function catat(Request $request, int $periodeId, string $kodeStokis, array $ids, ?string $keterangan, string $via, ?int $userId, bool $kunciQty = false): array
    {
        $batch = (string) Str::uuid();
        $files = [];
        $unit = 0;
        $qtyTotal = 0;

        DB::transaction(function () use ($request, $periodeId, $kodeStokis, $ids, $keterangan, $via, $userId, $batch, &$unit, &$qtyTotal, &$files, $kunciQty) {
            $items = SouvenirItem::where('periode_id', $periodeId)
                ->where('kode_stokis', $kodeStokis)
                ->whereIn('id', $ids)
                ->lockForUpdate()->get();

            foreach ($items as $item) {
                $sisa = $item->sisa;
                // $kunciQty (halaman publik): jumlah tidak bisa diubah, selalu seluruh sisa unit
                $isi  = $kunciQty ? null : $request->input("qty.{$item->id}");
                $qty  = ($isi === null || $isi === '') ? $sisa : min($sisa, max(0, (int) $isi));
                if ($qty <= 0) {
                    continue;
                }

                $fotoPath = $this->simpanFoto($request->input("foto.{$item->id}"), $item->periode_id, $item->id);
                $files[] = $fotoPath;

                SouvenirSerahTerima::create([
                    'periode_id'   => $item->periode_id,
                    'item_id'      => $item->id,
                    'kode_stokis'  => $item->kode_stokis,
                    'batch'        => $batch,
                    'tgl_serah'    => $request->input("tgl.{$item->id}"),
                    'qty'          => $qty,
                    'penerima'     => trim((string) $request->input("penerima.{$item->id}")),
                    'pic_stokis'   => trim((string) $request->input("pic.{$item->id}")) ?: null,
                    'keterangan'   => $keterangan,
                    'tanda_tangan' => $request->input("ttd.{$item->id}") ?: null,
                    'foto_path'    => $fotoPath,
                    'via'          => $via,
                    'created_by'   => $userId,
                ]);
                $item->hitungUlang();
                $unit++;
                $qtyTotal += $qty;
            }
        });

        return ['batch' => $batch, 'unit' => $unit, 'qty' => $qtyTotal];
    }

    /** Simpan foto bukti (JPEG hasil kompres di browser) ke storage privat; kembalikan path atau null. */
    private function simpanFoto(?string $dataUrl, int $periodeId, int $itemId): ?string
    {
        if (! $dataUrl || ! str_starts_with($dataUrl, 'data:image/jpeg;base64,')) {
            return null;
        }
        $bin = base64_decode(substr($dataUrl, 23), true);
        if ($bin === false || strlen($bin) < 100 || strlen($bin) > 1_100_000) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        if (! $info || $info[2] !== IMAGETYPE_JPEG) {
            return null; // bukan JPEG sungguhan
        }
        $path = "souvenir-foto/{$periodeId}/" . $itemId . '-' . Str::random(24) . '.jpg';
        Storage::disk('local')->put($path, $bin);

        return $path;
    }
}
