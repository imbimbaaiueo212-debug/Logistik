<tr class="js-head bg-slate-100 border-t-2 border-slate-300" data-tgl="{{ $tgl }}">
    <td colspan="10" class="p-2">
        <div class="flex flex-wrap items-center gap-3">
            <span class="font-semibold">Wadah Tgl Rilis {{ \Carbon\Carbon::parse($tgl)->format('d/m/Y') }}</span>
            <span class="text-xs text-gray-500"><span class="js-jml">{{ $jumlah }}</span> Item</span>
            @if($bukti)
                <a href="{{ route('items.wadah.bukti', $tgl) }}" target="_blank" class="text-sm text-blue-600 underline">Lihat bukti ({{ $bukti['nama'] }})</a>
                <span class="text-xs text-gray-400">satu bukti untuk semua Item di wadah ini</span>
            @else
                <span class="text-sm text-red-600 font-medium">Belum ada bukti: buka menu Item, klik tanggal rilis wadahnya</span>
            @endif
            <span class="js-beda-head hidden text-xs bg-red-100 text-red-700 border border-red-300 rounded-full px-2 py-0.5"></span>
        </div>
    </td>
</tr>
