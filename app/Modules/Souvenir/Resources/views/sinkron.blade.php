@extends('layouts.panel')

@section('title', 'Ambil Daftar dari Rekap Unit Aktif')

@section('content')
<div class="max-w-5xl mx-auto">
    <h1 class="text-2xl font-semibold text-navy-950">Ambil Daftar dari Rekap Unit Aktif</h1>
    <p class="text-sm text-navy-950/60 mt-1">Daftar unit penerima dan stokis penitipnya diambil dari halaman <a href="{{ route('order-manual-modul.rekap-unit-aktif') }}" class="underline">Rekap Unit Aktif</a> (Unit Kemitraan &times; pesanan biMBA Shop), dengan aturan yang sama dengan export souvenirnya. Tidak perlu Excel.</p>

    <div class="mt-4">@include('souvenir::_menu', ['aktif' => 'sinkron'])</div>
    @include('souvenir::_flash')

    <form method="GET" class="mt-5 bg-white rounded-2xl shadow-card p-5 flex gap-3 items-end flex-wrap">
        <input type="hidden" name="lihat" value="1">
        <div><label class="block text-xs text-navy-950/60 mb-1">Kelompok unit</label>
            <select name="kelompok" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white">
                <option value="YPAI" @selected($kelompok === 'YPAI')>YPAI (bawaan Rekap Unit Aktif)</option>
                <option value="PUA" @selected($kelompok === 'PUA')>PUW1</option>
                <option value="SEMUA" @selected($kelompok === 'SEMUA')>YPAI + PUW1</option>
            </select></div>
        <div><label class="block text-xs text-navy-950/60 mb-1">Cari unit / stokis (pemeriksaan)</label>
            <input name="cari" value="{{ $cari }}" placeholder="mis. kuningan atau 5327" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
        <label class="flex items-center gap-2 text-sm py-2"><input type="checkbox" name="segarkan" value="1"> Hitung ulang data (lebih lambat)</label>
        <button class="bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Lihat daftar</button>
    </form>

    @if($data)
        <div class="mt-5 bg-white rounded-2xl shadow-card p-6">
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-gray-50 rounded-xl p-3"><div class="text-xs text-navy-950/60">Unit penerima</div><div class="text-xl font-semibold">{{ count($data['unit']) }}</div></div>
                <div class="bg-gray-50 rounded-xl p-3"><div class="text-xs text-navy-950/60">Total souvenir</div><div class="text-xl font-semibold">{{ count($data['unit']) * \App\Modules\Souvenir\Services\SouvenirSumber::QTY_PER_UNIT }}</div></div>
                <div class="bg-gray-50 rounded-xl p-3"><div class="text-xs text-navy-950/60">Stokis</div><div class="text-xl font-semibold">{{ $perStokis->count() }}</div></div>
            </div>
            <p class="mt-2 text-xs text-navy-950/50">Data Rekap Unit Aktif per {{ $data['waktu'] }}. Setiap unit mendapat {{ \App\Modules\Souvenir\Services\SouvenirSumber::QTY_PER_UNIT }} souvenir.</p>

            @if($cari !== '')
                <div class="mt-5">
                    <h2 class="text-sm font-semibold text-navy-950">Pemeriksaan: "{{ $cari }}" ({{ $hasilCari->count() }} unit{{ $hasilCari->count() >= 80 ? ', 80 pertama' : '' }})</h2>
                    <div class="mt-2 overflow-x-auto border border-gray-100 rounded-xl">
                        <table class="min-w-full text-xs">
                            <thead class="bg-gray-50"><tr>
                                <th class="text-left px-2 py-2">No Cab</th><th class="text-left px-2 py-2">Unit</th><th class="text-left px-2 py-2">Masuk stokis</th>
                                <th class="text-left px-2 py-2">Stokis di Unit Kemitraan</th><th class="text-left px-2 py-2">Pesanan terakhir</th>
                                <th class="text-left px-2 py-2">Stokis pesanan terakhir</th><th class="text-left px-2 py-2">Lewat unit sesama mitra</th><th class="text-left px-2 py-2">NIM</th>
                            </tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($hasilCari as $u)
                                    <tr>
                                        <td class="px-2 py-1.5">{{ $u['no_cab'] }}</td><td class="px-2 py-1.5">{{ $u['nama_unit'] }}</td>
                                        <td class="px-2 py-1.5 font-semibold">{{ $u['nama_stokis'] }}</td>
                                        <td class="px-2 py-1.5">{{ $u['info']['vs1'] }}{{ $u['info']['vs2'] ? ' / ' . $u['info']['vs2'] : '' }}</td>
                                        <td class="px-2 py-1.5">{{ $u['info']['tgl_pesanan'] ?: '-' }} &middot; {{ $u['info']['vendor_pesanan'] ?: '-' }}@if(!empty($u['info']['catatan']))<div class="text-[11px] text-amber-700">{{ $u['info']['catatan'] }}</div>@endif</td>
                                        <td class="px-2 py-1.5">{{ $u['info']['stokis_vendor'] ?: '-' }}</td>
                                        <td class="px-2 py-1.5">{{ $u['info']['via'] ?: ($u['info']['stokis_via'] ?: '-') }}</td>
                                        <td class="px-2 py-1.5">{{ $u['info']['nim'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-2 py-4 text-center text-gray-500">Tidak ada unit yang cocok di daftar penerima souvenir.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('souvenir.sinkron.simpan') }}" class="mt-5">
                @csrf
                <input type="hidden" name="kelompok" value="{{ $kelompok }}">
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-navy-950/70 mb-1.5">Simpan ke</label>
                        <select name="periode_id" id="pilihPeriode" class="w-full border border-navy-950/15 rounded-xl px-3 py-2 bg-white text-sm">
                            <option value="">+ Periode baru</option>
                            @foreach($periodes as $p)<option value="{{ $p->id }}">Perbarui: {{ $p->nama }}</option>@endforeach
                        </select>
                        <p class="text-xs text-navy-950/50 mt-1">Memilih periode yang ada: unit baru ditambahkan dan unit lama diperbarui stokisnya. Unit yang sudah punya serah terima tidak diubah.</p>
                    </div>
                    <div class="baru"><label class="block text-sm font-medium text-navy-950/70 mb-1.5">Nama periode</label>
                        <input name="nama" value="{{ old('nama', 'Souvenir KLD27') }}" class="w-full border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
                    <div class="baru"><label class="block text-sm font-medium text-navy-950/70 mb-1.5">Edisi</label>
                        <input name="edisi" value="{{ old('edisi', 'KLD27') }}" class="w-full border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
                    <div class="baru"><label class="block text-sm font-medium text-navy-950/70 mb-1.5">Tanggal</label>
                        <input type="date" name="tanggal_input" value="{{ old('tanggal_input', now()->toDateString()) }}" class="w-full border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
                </div>

                <div class="mt-5 max-h-72 overflow-y-auto border border-gray-100 rounded-xl">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-50 sticky top-0"><tr><th class="text-left px-3 py-2">Stokis</th><th class="text-right px-3 py-2">Unit</th><th class="text-right px-3 py-2">Souvenir</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($perStokis as $kode => $s)
                                <tr><td class="px-3 py-1.5">{{ $s['nama'] }} <span class="text-gray-400">({{ $kode }})</span></td><td class="px-3 py-1.5 text-right">{{ $s['unit'] }}</td><td class="px-3 py-1.5 text-right">{{ $s['qty'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex gap-2">
                    <button class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Simpan daftar ini</button>
                    <a href="{{ route('souvenir.sinkron') }}" class="bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-5 py-2.5 rounded-xl">Batal</a>
                </div>
            </form>
        </div>
        <script>
            (function () {
                var s = document.getElementById('pilihPeriode');
                function t() { document.querySelectorAll('.baru').forEach(function (e) { e.style.display = s.value ? 'none' : ''; }); }
                s.addEventListener('change', t); t();
            })();
        </script>
    @endif
</div>
@endsection
