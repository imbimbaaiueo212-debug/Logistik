<?php

namespace App\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Daftar order biMBA Shop yang tidak ikut Sync karena item-nya di bawah minimum order. */
class DitolakMinimumController extends Controller
{
    private const RUMAH = ['jkt' => 'Jakarta Aktif', 'jktp' => 'Jakarta Pasif', 'lg' => 'Logistik Aktif', 'lgp' => 'Logistik Pasif'];

    public function index(Request $request)
    {
        $ada = Schema::hasTable('order_ditolak_minimum');
        $q = $ada ? DB::table('order_ditolak_minimum') : null;

        if ($q && $request->filled('cari')) {
            $c = '%' . trim($request->input('cari')) . '%';
            $q->where(fn ($w) => $w->where('id_pesan', 'like', $c)->orWhere('customer', 'like', $c)->orWhere('alasan', 'like', $c));
        }
        if ($q && $request->filled('sumber') && isset(self::RUMAH[$request->input('sumber')])) {
            $q->where('sumber', $request->input('sumber'));
        }

        return view('order::penjualan.ditolak_minimum', [
            'ada'   => $ada,
            'baris' => $q ? $q->orderByDesc('ditolak_pada')->paginate(50)->withQueryString() : null,
            'rumah' => self::RUMAH,
        ]);
    }
}
