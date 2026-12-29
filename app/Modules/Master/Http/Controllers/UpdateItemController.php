<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\Item;
use App\Modules\Master\Models\ItemUpdateUsulan;
use App\Modules\Master\Models\ProductMoq;
use Illuminate\Http\Request;

/** Menu Item > Data Item > Update Item: usulan MOQ / Ukuran / Halaman dari import supplier, diputuskan admin (ACC / Tolak). */
class UpdateItemController extends Controller
{
    public function index(Request $request)
    {
        $tersedia = ItemUpdateUsulan::tersedia();
        $status = in_array($request->input('status'), ['menunggu', 'ditolak', 'disetujui', 'semua'], true) ? $request->input('status') : 'menunggu';
        $perPage = in_array((int) $request->input('per_page', 20), [20, 50, 100, 250, 500], true) ? (int) $request->input('per_page', 20) : 20;

        $jumlah = ['menunggu' => 0, 'ditolak' => 0, 'disetujui' => 0];
        $usulan = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
        $itemMap = collect();
        if ($tersedia) {
            foreach (ItemUpdateUsulan::selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status') as $k => $n) {
                $jumlah[$k] = (int) $n;
            }
            $q = ItemUpdateUsulan::query()->with(['product:id,label,name', 'supplier:id,kode_supplier,nama_supplier']);
            if ($status !== 'semua') { $q->where('status', $status); }
            if ($request->filled('cari')) {
                $c = '%' . $request->cari . '%';
                $q->whereHas('product', fn ($p) => $p->where('label', 'like', $c)->orWhere('name', 'like', $c)->orWhere('sku', 'like', $c));
            }
            $usulan = $q->orderByRaw("FIELD(status, 'menunggu', 'ditolak', 'disetujui')")->orderByDesc('id')->paginate($perPage)->withQueryString();
            $itemMap = Item::whereIn('product_id', $usulan->pluck('product_id'))->get(['product_id', 'ukuran', 'hal'])->keyBy('product_id');
        }

        return view('master::items.perbarui', [
            'tersedia' => $tersedia, 'usulan' => $usulan, 'status' => $status, 'jumlah' => $jumlah, 'perPage' => $perPage,
            'itemMap' => $itemMap, 'moqSekarang' => ProductMoq::peta(),
        ]);
    }

    /** Buka bukti usulan (file privat, butuh login). */
    public function bukti(int $id)
    {
        $u = ItemUpdateUsulan::findOrFail($id);
        abort_unless($u->bukti_path && \Illuminate\Support\Facades\Storage::exists($u->bukti_path), 404, 'Bukti tidak ditemukan.');

        return \Illuminate\Support\Facades\Storage::response($u->bukti_path, $u->bukti_nama ?: basename($u->bukti_path));
    }

    /** Halaman Edit usulan: koreksi isi sebelum diputuskan (mis. salah baca dari PDF). */
    public function edit(int $id)
    {
        $u = ItemUpdateUsulan::with(['product:id,label,name', 'supplier:id,kode_supplier,nama_supplier'])->findOrFail($id);
        if ($u->status !== 'menunggu') {
            return redirect()->route('items.perbarui', ['status' => $u->status])->with('error', 'Hanya usulan yang menunggu yang bisa diedit.');
        }
        $item = Item::where('product_id', $u->product_id)->first(['product_id', 'ukuran', 'hal']);

        return view('master::items.perbarui_edit', [
            'u' => $u, 'item' => $item, 'moqSekarang' => ProductMoq::peta()[$u->product_id][$u->supplier_id] ?? null,
        ]);
    }

    /** Simpan koreksi usulan. */
    public function ubah(Request $request, int $id)
    {
        $u = ItemUpdateUsulan::findOrFail($id);
        if ($u->status !== 'menunggu') {
            return back()->with('error', 'Hanya usulan yang menunggu yang bisa diedit.');
        }
        $data = $request->validate([
            'ukuran' => 'nullable|string|max:50',
            'hal'    => 'nullable|integer|min:1|max:100000',
            'moq'    => 'nullable|integer|min:1|max:100000000',
            'catatan' => 'nullable|string|max:190',
            'tanggal_rilis' => 'nullable|date',
            'bukti' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $u->update(['ukuran' => filled($data['ukuran'] ?? null) ? trim($data['ukuran']) : null, 'hal' => $data['hal'] ?? null, 'moq' => $data['moq'] ?? null,
            'catatan' => filled($data['catatan'] ?? null) ? trim($data['catatan']) : null]);
        if (ItemUpdateUsulan::buktiAktif()) {
            $ekstra = ['tanggal_rilis' => filled($data['tanggal_rilis'] ?? null) ? $data['tanggal_rilis'] : $u->tanggal_rilis];
            if ($request->hasFile('bukti')) {
                $f = $request->file('bukti');
                $ekstra['bukti_path'] = $f->store('bukti-update-item');
                $ekstra['bukti_nama'] = mb_substr($f->getClientOriginalName(), 0, 250);
            }
            $u->update($ekstra);
        }

        return redirect()->route('items.perbarui')->with('success', 'Usulan ' . ($u->product?->label ?? '') . ' diperbarui.');
    }

    public function setujui(int $id)
    {
        $u = ItemUpdateUsulan::findOrFail($id);

        $ok = $u->setujui();

        return back()->with($ok ? 'success' : 'error', $ok ? 'Usulan disetujui: MOQ, Ukuran, dan Halaman sudah berlaku.' : 'Usulan sudah diputuskan sebelumnya.');
    }

    public function tolak(Request $request, int $id)
    {
        $u = ItemUpdateUsulan::findOrFail($id);
        $ok = $u->tolak($request->input('alasan'));

        return back()->with($ok ? 'success' : 'error', $ok ? 'Usulan ditolak. Data yang berlaku tidak berubah.' : 'Usulan sudah diputuskan sebelumnya.');
    }

    public function setujuiSemua()
    {
        $n = 0;
        foreach (ItemUpdateUsulan::where('status', 'menunggu')->get() as $u) {
            if ($u->setujui()) { $n++; }
        }

        return back()->with($n ? 'success' : 'error', $n ? "{$n} usulan disetujui." : 'Tidak ada usulan yang menunggu.');
    }

    public function hapus(int $id)
    {
        $u = ItemUpdateUsulan::findOrFail($id);
        abort_if($u->status === 'menunggu', 422, 'Usulan yang menunggu harus di-ACC atau ditolak dulu.');
        $u->delete();

        return back()->with('success', 'Riwayat usulan dihapus.');
    }
}
