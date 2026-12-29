@extends('layouts.panel')

@section('title', 'Wadah Bukti')

@section('content')
<div class="bg-white rounded-2xl shadow p-6">
    @if(session('success'))<div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{!! \App\Support\HtmlAman::bersih(session('success')) !!}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>@endif

    <h3 class="text-xl font-semibold">Wadah Bukti</h3>
    <p class="text-sm text-gray-500">Item yang belum disetujui dikelompokkan per Tanggal Rilis. Satu bukti untuk satu wadah; ketik juga harga persis seperti di bukti supaya Persetujuan Item bisa memberi peringatan bila Harga Beli berbeda.</p>

    @if(empty($wadah))
        <div class="py-10 text-center text-gray-400">Tidak ada Item yang menunggu bukti. Semua Item sudah disetujui.</div>
    @else
    <div class="mt-4">
                @foreach($wadah as $w)
            <form action="{{ route('items.wadah.simpan', $w['tgl']) }}" method="POST" enctype="multipart/form-data" class="border rounded-xl p-4 mb-3 {{ $w['bukti'] ? 'border-green-300 bg-green-50/40' : 'border-red-300 bg-red-50/40' }}">
                @csrf
                <div class="flex flex-wrap items-center gap-3 mb-2">
                    <span class="font-semibold">Tgl Rilis {{ \Carbon\Carbon::parse($w['tgl'])->format('d/m/Y') }}</span>
                    <span class="text-xs text-gray-500">{{ $w['items']->count() }} Item</span>
                    @if($w['bukti'])
                        <a href="{{ route('items.wadah.bukti', $w['tgl']) }}" target="_blank" class="text-sm text-blue-600 underline">Lihat bukti ({{ $w['bukti']['nama'] }})</a>
                    @else
                        <span class="text-sm text-red-600 font-medium">Belum ada bukti, upload di bawah</span>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="text-sm w-full">
                        <thead><tr class="text-left text-gray-500"><th class="py-1 pr-3">Item</th><th class="py-1 pr-3">Status</th><th class="py-1 pr-3 text-right">Harga diajukan</th><th class="py-1 text-right">Harga di bukti (Rp)</th></tr></thead>
                        <tbody>
                        @foreach($w['items'] as $wi)
                            <tr class="border-t">
                                <td class="py-1 pr-3">{{ $wi->name }} <span class="text-xs text-gray-400">{{ $wi->label }}</span></td>
                                <td class="py-1 pr-3 text-xs">{{ $wi->persetujuan === 'ditolak' ? 'Ditolak' : 'Menunggu' }}</td>
                                <td class="py-1 pr-3 text-right">{{ $wi->harga_beli_awal !== null ? 'Rp ' . number_format((float) $wi->harga_beli_awal, 0, ',', '.') : '-' }}</td>
                                <td class="py-1 text-right"><input type="number" min="0" step="any" name="harga_bukti[{{ $wi->id }}]" value="{{ $wi->harga_bukti !== null ? (float) $wi->harga_bukti : '' }}" class="border rounded px-2 py-1 w-32 text-right" placeholder="sesuai bukti"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-3 mt-3">
                    <input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" class="border rounded p-1 text-sm bg-white">
                    <button class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-1.5 rounded text-sm">Simpan Bukti &amp; Harga</button>
                    <span class="text-xs text-gray-500">Ketik harga persis seperti di bukti. Admin akan diberi peringatan di Persetujuan Item bila Harga Beli berbeda.</span>
                </div>
            </form>
        @endforeach
    </div>
    @endif
</div>
@endsection
