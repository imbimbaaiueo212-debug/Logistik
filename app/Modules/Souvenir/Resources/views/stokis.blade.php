@extends('layouts.panel')

@section('title', $namaStokis . ' - Souvenir')

@section('content')
<div class="max-w-7xl mx-auto">
    <a href="{{ route('souvenir.index', ['periode' => $periode->id]) }}" class="text-sm text-navy-950/60 hover:underline">&larr; Rekap per Stokis</a>
    <div class="flex items-start justify-between flex-wrap gap-3 mt-1">
        <div>
            <h1 class="text-2xl font-semibold text-navy-950">{{ $namaStokis }} <span class="text-base text-navy-950/50">({{ $kode }})</span></h1>
            <p class="text-sm text-navy-950/60 mt-1">{{ $periode->nama }} &middot; {{ $ringkas->unit }} unit &middot; {{ $ringkas->diserahkan }} dari {{ $ringkas->qty }} souvenir sudah diserahkan ({{ $ringkas->selesai }} unit selesai)</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('souvenir.cetak-daftar', ['kode' => $kode, 'periode' => $periode->id]) }}" target="_blank" class="bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-4 py-2.5 rounded-xl">Cetak daftar</a>
            <a href="{{ route('souvenir.cetak-daftar', ['kode' => $kode, 'periode' => $periode->id, 'hanya' => 'belum']) }}" target="_blank" class="bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-4 py-2.5 rounded-xl">Cetak yang belum</a>
            <a href="{{ route('souvenir.riwayat', ['periode' => $periode->id, 'stokis' => $kode]) }}" class="bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-4 py-2.5 rounded-xl">Riwayat</a>
        </div>
    </div>
    @include('souvenir::_flash')

    {{-- Link publik untuk stokis (tanpa login) --}}
    <div class="mt-4 bg-white rounded-2xl shadow-card p-4">
        <div class="flex items-start justify-between gap-3 flex-wrap">
            <div>
                <div class="font-semibold text-navy-950 text-sm">Link untuk stokis (tanpa login)</div>
                <div class="text-xs text-navy-950/60 mt-0.5">Stokis yang membuka link ini hanya melihat dan mencatat unit milik <b>{{ $namaStokis }}</b>. Tidak bisa membatalkan transaksi.</div>
            </div>
            @if($akses)
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $akses->berlaku ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                    {{ ! $akses->aktif ? 'Dimatikan' : ($akses->berlaku ? 'Aktif' : 'Kedaluwarsa') }}{{ $akses->pin_hash ? ' · PIN' : ' · tanpa PIN' }}
                </span>
            @endif
        </div>

        @if($akses)
            <div class="mt-3 flex gap-2 flex-wrap items-center">
                <input id="linkStokis" readonly value="{{ route('souvenir.publik', $akses->token) }}" class="flex-1 min-w-[260px] border border-navy-950/15 rounded-xl px-3 py-2 text-xs bg-gray-50" onclick="this.select()">
                <button type="button" class="bg-navy-700 text-white text-sm font-semibold px-4 py-2 rounded-xl" onclick="var e=document.getElementById('linkStokis');e.select();navigator.clipboard ? navigator.clipboard.writeText(e.value) : document.execCommand('copy');this.textContent='Tersalin';">Salin link</button>
                <form method="POST" action="{{ route('souvenir.akses.matikan', $akses) }}">@csrf<button class="border border-navy-950/15 text-sm px-4 py-2 rounded-xl">{{ $akses->aktif ? 'Matikan' : 'Aktifkan' }}</button></form>
                <form method="POST" action="{{ route('souvenir.akses.ganti', $akses) }}" onsubmit="return confirm('Buat link baru? Link yang lama langsung tidak bisa dipakai.')">@csrf<button class="border border-navy-950/15 text-sm px-4 py-2 rounded-xl">Ganti link</button></form>
            </div>
            @if($akses->terakhir_dibuka_at)<div class="text-[11px] text-navy-950/50 mt-2">Terakhir dibuka stokis: {{ $akses->terakhir_dibuka_at->format('d/m/Y H:i') }}</div>@endif
        @endif

        <form method="POST" action="{{ route('souvenir.akses.simpan') }}" class="mt-3 flex gap-3 flex-wrap items-end">
            @csrf
            <input type="hidden" name="periode_id" value="{{ $periode->id }}">
            <input type="hidden" name="kode_stokis" value="{{ $kode }}">
            <div><label class="block text-[11px] text-navy-950/60 mb-1">PIN (4-8 angka, opsional tapi disarankan)</label>
                <input name="pin" inputmode="numeric" maxlength="8" autocomplete="off" placeholder="{{ $akses && $akses->pin_hash ? 'isi untuk mengganti PIN' : 'mis. 482910' }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm w-48"></div>
            <div><label class="block text-[11px] text-navy-950/60 mb-1">Berlaku sampai (opsional)</label>
                <input type="date" name="berlaku_sampai" min="{{ now()->addDay()->toDateString() }}" value="{{ $akses && $akses->berlaku_sampai ? $akses->berlaku_sampai->toDateString() : '' }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
            @if($akses && $akses->pin_hash)<label class="flex items-center gap-2 text-xs py-2"><input type="checkbox" name="hapus_pin" value="1"> Hapus PIN</label>@endif
            <button class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2 rounded-xl">{{ $akses ? 'Simpan pengaturan' : 'Buat link' }}</button>
        </form>
    </div>

    <form method="GET" class="mt-4 bg-white rounded-2xl shadow-card p-4 flex gap-3 flex-wrap items-end">
        <input type="hidden" name="periode" value="{{ $periode->id }}">
        <div><label class="block text-xs text-navy-950/60 mb-1">Cari unit / No Cab</label>
            <input name="cari" value="{{ $cari }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm" placeholder="Nama unit atau no cab"></div>
        <div><label class="block text-xs text-navy-950/60 mb-1">Status</label>
            <select name="status" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white">
                <option value="">Semua</option>
                @foreach(['belum' => 'Belum diambil', 'sebagian' => 'Sebagian', 'selesai' => 'Selesai'] as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach
            </select></div>
        <button class="bg-navy-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Terapkan</button>
        <a href="{{ route('souvenir.stokis', ['kode' => $kode, 'periode' => $periode->id]) }}" class="text-sm text-navy-950/60 py-2.5">Reset</a>
    </form>

    <form method="POST" action="{{ route('souvenir.serah') }}" class="mt-4" id="formSerah">
        @csrf
        <input type="hidden" name="periode_id" value="{{ $periode->id }}">
        <input type="hidden" name="kode_stokis" value="{{ $kode }}">

        <div class="bg-white rounded-2xl shadow-card p-4 sticky top-2 z-10">
            <div class="flex gap-3 flex-wrap items-end">
                <div class="text-xs text-navy-950/60 w-full">Centang unit yang mengambil souvenir. Tanggal terima, nama penerima, dan tanda tangan diisi <b>per unit</b> di baris yang terbuka. Untuk mengisi banyak sekaligus, pakai isian massal:</div>
                <div><label class="block text-xs text-navy-950/60 mb-1">Tanggal terima (massal)</label>
                    <input type="date" id="massTgl" max="{{ now()->toDateString() }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
                <div><label class="block text-xs text-navy-950/60 mb-1">Diterima oleh (massal)</label>
                    <input id="massPenerima" maxlength="150" placeholder="Nama penerima" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm w-56"></div>
                <button type="button" id="massTerapkan" class="bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-4 py-2.5 rounded-xl">Terapkan ke yang dicentang</button>
                <div class="flex-1 min-w-[160px]"><label class="block text-xs text-navy-950/60 mb-1">Keterangan (opsional)</label>
                    <input name="keterangan" value="{{ old('keterangan') }}" maxlength="255" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm w-full"></div>
                <button class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl" onclick="return cekPilih()">Catat serah terima (<span id="jmlPilih">0</span>)</button>
            </div>
        </div>

        <div class="mt-3 bg-white rounded-2xl shadow-card overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-navy-950/5 text-navy-950/70">
                    <tr>
                        <th class="px-3 py-3 w-10 text-left">No</th>
                        <th class="text-left px-3 py-3">No Cab</th>
                        <th class="text-left px-3 py-3">Unit</th>
                        <th class="text-left px-3 py-3">Telp</th>
                        <th class="text-right px-3 py-3">Souvenir</th>
                        <th class="text-right px-3 py-3">Diserahkan</th>
                        <th class="text-right px-3 py-3">Sisa</th>
                        <th class="text-left px-3 py-3">Status</th>
                        <th class="text-right px-3 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $i)
                        @php $st = $i->status_serah; @endphp
                        <tr class="{{ $st === 'selesai' ? 'bg-emerald-50/40' : 'hover:bg-gray-50' }}">
                            <td class="px-3 py-2 text-gray-500">{{ $items->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-2">{{ $i->no_cab }}</td>
                            <td class="px-3 py-2"><div class="font-medium">{{ $i->nama_unit }}</div><div class="text-xs text-navy-950/50">{{ $i->jenis_unit }} &middot; {{ $i->kab_kota }}</div></td>
                            <td class="px-3 py-2 text-xs">{{ $i->no_telp }}</td>
                            <td class="px-3 py-2 text-right">{{ $i->qty }}</td>
                            <td class="px-3 py-2 text-right text-emerald-700">{{ $i->qty_diserahkan }}</td>
                            <td class="px-3 py-2 text-right {{ $i->sisa ? 'text-amber-700 font-semibold' : 'text-gray-400' }}">{{ $i->sisa }}</td>
                            <td class="px-3 py-2">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ ['belum' => 'bg-gray-100 text-gray-600', 'sebagian' => 'bg-amber-100 text-amber-800', 'selesai' => 'bg-emerald-100 text-emerald-800'][$st] }}">{{ ['belum' => 'Belum', 'sebagian' => 'Sebagian', 'selesai' => 'Selesai'][$st] }}</span>
                                @if($i->tgl_serah_terakhir)<div class="text-[11px] text-navy-950/50">{{ $i->tgl_serah_terakhir->format('d/m/Y') }}</div>@endif
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <input type="checkbox" name="item_ids[]" value="{{ $i->id }}" class="cek" data-id="{{ $i->id }}" {{ $st === 'selesai' ? 'disabled' : '' }} @checked(in_array($i->id, array_map('intval', (array) old('item_ids', []))))>
                                @if($i->serahTerimas->isNotEmpty())
                                    <button type="button" class="ml-3 text-xs text-navy-700 hover:underline" onclick="document.getElementById('r{{ $i->id }}').classList.toggle('hidden')">Riwayat ({{ $i->serahTerimas->whereNull('dibatalkan_at')->count() }})</button>
                                @endif
                            </td>
                        </tr>
                        @if($i->sisa)
                            <tr id="d{{ $i->id }}" class="hidden bg-emerald-50/60 detail-unit" data-id="{{ $i->id }}" data-nama="{{ $i->nama_unit }}">
                                <td></td>
                                <td colspan="8" class="px-3 py-3">
                                    <div class="flex gap-3 flex-wrap items-end">
                                        <div><label class="block text-[11px] text-navy-950/60 mb-1">Jumlah</label>
                                            <input type="number" name="qty[{{ $i->id }}]" min="0" max="{{ $i->sisa }}" value="{{ old('qty.' . $i->id, $i->sisa) }}" disabled class="f-qty w-16 border border-navy-950/15 rounded-lg px-2 py-1.5 text-center text-sm bg-white"></div>
                                        <div><label class="block text-[11px] text-navy-950/60 mb-1">Tanggal terima</label>
                                            <input type="date" name="tgl[{{ $i->id }}]" value="{{ old('tgl.' . $i->id) }}" max="{{ now()->toDateString() }}" disabled class="f-tgl border border-navy-950/15 rounded-lg px-2 py-1.5 text-sm bg-white"></div>
                                        <div><label class="block text-[11px] text-navy-950/60 mb-1">Diterima oleh</label>
                                            <input name="penerima[{{ $i->id }}]" value="{{ old('penerima.' . $i->id) }}" maxlength="150" placeholder="Nama penerima" disabled class="f-penerima w-56 border border-navy-950/15 rounded-lg px-2 py-1.5 text-sm bg-white"></div>
                                        <div>
                                            <label class="block text-[11px] text-navy-950/60 mb-1">Tanda tangan</label>
                                            <input type="hidden" name="ttd[{{ $i->id }}]" value="{{ old('ttd.' . $i->id) }}" disabled class="f-ttd">
                                            <div class="flex items-center gap-2">
                                                <img class="ttd-prev h-9 border border-navy-950/15 rounded bg-white {{ old('ttd.' . $i->id) ? '' : 'hidden' }}" alt="" src="{{ old('ttd.' . $i->id) }}">
                                                <button type="button" class="ttd-buka border border-navy-950/15 bg-white rounded-lg px-3 py-1.5 text-xs font-semibold text-navy-950">{{ old('ttd.' . $i->id) ? 'Ulangi' : 'Tanda tangan' }}</button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] text-navy-950/60 mb-1">Foto bukti</label>
                                            <input type="hidden" name="foto[{{ $i->id }}]" value="" disabled class="f-foto">
                                            <input type="file" accept="image/*" class="foto-file hidden">
                                            <div class="flex items-center gap-2">
                                                <img class="foto-prev h-9 w-9 object-cover border border-navy-950/15 rounded bg-white hidden" alt="">
                                                <button type="button" class="foto-buka border border-navy-950/15 bg-white rounded-lg px-3 py-1.5 text-xs font-semibold text-navy-950">Ambil foto</button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                        @if($i->serahTerimas->isNotEmpty())
                            <tr id="r{{ $i->id }}" class="hidden bg-gray-50">
                                <td></td>
                                <td colspan="8" class="px-3 py-2">
                                    @foreach($i->serahTerimas as $t)
                                        <div class="flex items-center gap-3 text-xs py-1 {{ $t->dibatalkan_at ? 'text-gray-400 line-through' : '' }}">
                                            <span>{{ $t->tgl_serah->format('d/m/Y') }}</span><span>{{ $t->qty }} souvenir</span><span>diterima {{ $t->penerima }}</span>@if($t->via === 'publik')<span class="text-amber-700">(dicatat stokis)</span>@endif
                                            @if($t->keterangan)<span>&middot; {{ $t->keterangan }}</span>@endif
                                            @if($t->dibatalkan_at)<span class="no-underline text-red-500">(dibatalkan{{ $t->alasan_batal ? ': ' . $t->alasan_batal : '' }})</span>
                                            @else
                                                <a href="{{ route('souvenir.bukti', $t->batch) }}" target="_blank" class="text-navy-700 hover:underline">bukti</a>
                                                @if($t->foto_path)<a href="{{ route('souvenir.foto', $t) }}" target="_blank" class="text-navy-700 hover:underline">foto</a>@endif
                                                <button type="submit" form="batal{{ $t->id }}" class="text-red-600 hover:underline">batalkan</button>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Tidak ada unit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{-- form batal terpisah (tidak boleh bersarang di dalam form serah terima) --}}
    @foreach($items as $i)
        @foreach($i->serahTerimas->whereNull('dibatalkan_at') as $t)
            <form id="batal{{ $t->id }}" method="POST" action="{{ route('souvenir.batal', $t) }}" onsubmit="var a = prompt('Alasan pembatalan (boleh kosong):'); if (a === null) { return false; } this.alasan.value = a; return true;">
                @csrf <input type="hidden" name="alasan" value="">
            </form>
        @endforeach
    @endforeach

    <div class="mt-4">{{ $items->links() }}</div>
</div>

@include('souvenir::_serah-js')
@endsection
