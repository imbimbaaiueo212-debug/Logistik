@extends('layouts.panel')

@section('title', 'Persetujuan Item')

@section('content')
@include('partials.page-header', [
    'title'    => 'Persetujuan Item',
    'subtitle' => 'Item baru dikelompokkan per Tanggal Rilis (satu wadah, satu bukti). Klik wadah untuk melihat isinya, lalu setujui semuanya sekali klik. Produk baru tidak lewat Quotation. Baris "Update Item dari supplier" berisi usulan MOQ, Ukuran, dan Halaman hasil import.',
])

@include('partials.flash')

@unless($aktif)
    <div class="p-4 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-xl text-sm">
        Kolom persetujuan belum ada di database. Jalankan file <b>6-persetujuan-item.sql</b> di phpMyAdmin dulu, lalu muat ulang halaman ini.
    </div>
@else
    <div class="flex gap-2 mb-4 text-sm">
        @foreach(['menunggu' => 'Menunggu', 'ditolak' => 'Ditolak', 'disetujui' => 'Disetujui'] as $k => $lb)
            <a href="{{ route('persetujuan-item.index', ['tab' => $k]) }}"
               class="px-4 py-2 rounded-lg border {{ $tab === $k ? 'bg-blue-500 text-white border-blue-500' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                {{ $lb }} @if(isset($hitung[$k]))<span data-hitung="{{ $k }}" @if(($hitung[$k] ?? 0) < 1) style="display:none" @endif class="ml-1 inline-block min-w-[20px] text-center rounded-full text-xs px-1.5 {{ $tab === $k ? 'bg-white text-blue-600' : 'bg-red-500 text-white' }}">{{ $hitung[$k] }}</span>@endif
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs">
                <tr>
                    <th class="px-4 py-3 text-left">No</th>
                    <th class="px-4 py-3 text-left">Wadah Item</th>
                    <th class="px-4 py-3 text-left">Tanggal Rilis</th>
                    <th class="px-4 py-3 text-right">Jumlah Item</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Bukti</th>
                </tr>
            </thead>
            <tbody id="isi-daftar" class="divide-y divide-gray-100">
                @include('master::persetujuan_item._daftar', ['wadah' => $wadah, 'tab' => $tab, 'buktiWadah' => $buktiWadah, 'usulan' => $usulan ?? 0])
            </tbody>
        </table>
    </div>
    <div class="text-xs text-gray-400 mt-3">Daftar ini diperbarui otomatis; wadah dan Item baru langsung muncul tanpa perlu refresh.</div>

    <script>
    (function () {
        const isi = document.getElementById('isi-daftar');
        async function cek() {
            if (document.hidden) return;
            try {
                const r = await fetch(@json(route('persetujuan-item.data')) + '?tab=' + @json($tab), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!r.ok) return;
                const d = await r.json();
                isi.innerHTML = d.html;
                document.querySelectorAll('[data-hitung]').forEach(function (el) { const v = d.jumlah[el.dataset.hitung]; if (v !== undefined) { el.textContent = v; el.style.display = v > 0 ? '' : 'none'; } });
            } catch (e) { /* diam: coba lagi pada putaran berikutnya */ }
        }
        setInterval(cek, 8000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) cek(); });
    })();
    </script>
@endunless
@endsection
