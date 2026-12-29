<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Master\Models\Product;
use Illuminate\Http\Request;
use App\Modules\Master\Models\Category;
use Maatwebsite\Excel\Facades\Excel;
use App\Modules\Master\Exports\ProductsExport;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 20);

        if (!in_array($perPage, [10, 20, 50, 100, 250, 500, 1000, 5000])) {
            $perPage = 20;
        }

        $jenis       = $request->input('jenis');
        $kategori    = $request->input('kategori');
        $subKategori = $request->input('sub_kategori');
        $label       = $request->input('label');

        /*
        |--------------------------------------------------------------------------
        | QUERY UTAMA PRODUK
        |--------------------------------------------------------------------------
        | Semua filter mengikuti nilai master produk secara langsung.
        */

        $query = Product::rekap()->with(['hargaBatch.supplier', 'penyesuaianRows.batch', 'barisBatchTerakhir.batch.supplier', 'barisBeliBelumJual', 'suppliers']);

        if (!empty($jenis)) {
            $query->where('jenis', $jenis);
        }

        if (!empty($kategori)) {
            $query->where('kategori', $kategori);
        }

        if (!empty($subKategori)) {
            $query->where('sub_kategori', $subKategori);
        }

        if (!empty($label)) {
            $query->where('label', $label);
        }

        $products = $query
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | FILTER JENIS
        |--------------------------------------------------------------------------
        | Jenis mengikuti Kategori + Sub Kategori
        */

        $jenisQuery = Product::rekap();

        if (!empty($kategori)) {
            $jenisQuery->where('kategori', $kategori);
        }

        if (!empty($subKategori)) {
            $jenisQuery->where('sub_kategori', $subKategori);
        }

        $jenisList = $jenisQuery
            ->whereNotNull('jenis')
            ->where('jenis', '!=', '')
            ->distinct()
            ->orderBy('jenis')
            ->pluck('jenis');

        /*
        |--------------------------------------------------------------------------
        | FILTER KATEGORI
        |--------------------------------------------------------------------------
        | Kategori mengikuti Jenis + Sub Kategori
        */

        $kategoriQuery = Product::rekap();

        if (!empty($jenis)) {
            $kategoriQuery->where('jenis', $jenis);
        }

        if (!empty($subKategori)) {
            $kategoriQuery->where('sub_kategori', $subKategori);
        }

        $kategoriList = $kategoriQuery
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        /*
        |--------------------------------------------------------------------------
        | FILTER SUB KATEGORI
        |--------------------------------------------------------------------------
        | Sub Kategori mengikuti Jenis + Kategori
        */

        $subKategoriQuery = Product::rekap();

        if (!empty($jenis)) {
            $subKategoriQuery->where('jenis', $jenis);
        }

        if (!empty($kategori)) {
            $subKategoriQuery->where('kategori', $kategori);
        }

        $subKategoriList = $subKategoriQuery
            ->whereNotNull('sub_kategori')
            ->where('sub_kategori', '!=', '')
            ->distinct()
            ->orderBy('sub_kategori')
            ->pluck('sub_kategori');

        /*
        |--------------------------------------------------------------------------
        | FILTER LABEL
        |--------------------------------------------------------------------------
        | Label mengikuti Jenis + Kategori + Sub Kategori
        */

        $labelQuery = Product::rekap();

        if (!empty($jenis)) {
            $labelQuery->where('jenis', $jenis);
        }

        if (!empty($kategori)) {
            $labelQuery->where('kategori', $kategori);
        }

        if (!empty($subKategori)) {
            $labelQuery->where('sub_kategori', $subKategori);
        }

        $labelList = $labelQuery
            ->whereNotNull('label')
            ->where('label', '!=', '')
            ->distinct()
            ->orderBy('label')
            ->pluck('label');

        /*
        |--------------------------------------------------------------------------
        | RETURN VIEW
        |--------------------------------------------------------------------------
        */

        return view(
            'master::products.index',
            compact(
                'products',
                'jenisList',
                'kategoriList',
                'subKategoriList',
                'labelList',
                'perPage'
            )
        );
    }

    public function export(Request $request)
    {
        // mengikuti filter yang sedang dipilih di halaman Rekap
        return Excel::download(new ProductsExport($request->only(['jenis', 'kategori', 'sub_kategori', 'label'])), 'rekap-produk.xlsx');
    }
}
