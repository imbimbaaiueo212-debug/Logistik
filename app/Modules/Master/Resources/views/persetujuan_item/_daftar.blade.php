@if(($usulan ?? 0) > 0)
    <tr class="hover:bg-gray-50 bg-orange-50/40">
        <td class="px-4 py-3 text-gray-500">&bull;</td>
        <td class="px-4 py-3">
            <a href="{{ route('items.perbarui', ['status' => $tab]) }}" class="font-semibold text-[#162749] hover:text-[#E85D2A]">UPDATE ITEM DARI SUPPLIER</a>
            <div class="text-[11px] text-gray-400">MOQ, Ukuran, Halaman hasil import</div>
        </td>
        <td class="px-4 py-3 text-gray-400">-</td>
        <td class="px-4 py-3 text-right font-semibold">{{ $usulan }}</td>
        <td class="px-4 py-3 whitespace-nowrap">
            @if($tab === 'menunggu')<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-800">Menunggu persetujuan</span>
            @elseif($tab === 'ditolak')<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-800">Ditolak</span>
            @else<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-800">&#10003; Disetujui</span>@endif
        </td>
        <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route('items.perbarui', ['status' => $tab]) }}" class="text-blue-600 underline text-xs">Buka Update Item</a></td>
    </tr>
@endif
@forelse($wadah as $w)
    @php $tgl = \Carbon\Carbon::parse($w->tgl); $bukti = $buktiWadah[$w->tgl] ?? null; @endphp
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 text-gray-500">{{ $loop->iteration }}</td>
        <td class="px-4 py-3">
            <a href="{{ route('persetujuan-item.rilis', $w->tgl) }}" class="font-semibold text-[#162749] hover:text-[#E85D2A]">ITEM RILIS {{ strtoupper($tgl->translatedFormat('j F Y')) }}</a>
            <div class="text-[11px] text-gray-400">Wadah tahun {{ $tgl->format('Y') }}</div>
        </td>
        <td class="px-4 py-3 font-semibold"><a href="{{ route('persetujuan-item.rilis', $w->tgl) }}" class="hover:text-[#E85D2A]">{{ $tgl->translatedFormat('j F Y') }}</a></td>
        <td class="px-4 py-3 text-right font-semibold">{{ $tab === 'ditolak' ? $w->ditolak : ($tab === 'disetujui' ? $w->disetujui : $w->menunggu) }}</td>
        <td class="px-4 py-3 whitespace-nowrap">
            @if($tab === 'menunggu')
                <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-800">Menunggu persetujuan</span>
                @if((int) $w->beda > 0)<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-700">{{ $w->beda }} beda dari bukti</span>@endif
                @if((int) $w->kosong > 0)<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">{{ $w->kosong }} harga bukti belum diisi</span>@endif
            @elseif($tab === 'ditolak')
                <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-800">Ditolak</span>
            @else
                <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-800">&#10003; Disetujui {{ $w->terakhir ? \Carbon\Carbon::parse($w->terakhir)->format('d/m/Y') : '' }}</span>
            @endif
        </td>
        <td class="px-4 py-3 whitespace-nowrap">
            @if($bukti)
                <a href="{{ route('items.wadah.bukti', $w->tgl) }}" target="_blank" class="text-blue-600 underline text-xs">Lihat bukti</a>
            @else
                <span class="text-xs text-red-600 font-medium">Belum ada bukti</span>
            @endif
        </td>
    </tr>
@empty
    @if(($usulan ?? 0) < 1)<tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Tidak ada wadah {{ $tab }}.</td></tr>@endif
@endforelse
