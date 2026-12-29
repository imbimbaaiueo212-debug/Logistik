<tr class="border-b align-top js-baris" data-pengali="{{ $pv['pengali'] }}" data-isi="{{ $pv['isi'] }}" data-id="{{ $it->id }}" data-tgl="{{ $it->tanggal_wadah }}" data-bukti="{{ $it->harga_bukti !== null ? (float) $it->harga_bukti : '' }}">
    <td class="p-2 js-no"></td>
    <td class="p-2">
        <div class="font-medium">{{ $it->name }}</div>
        <div class="text-xs text-gray-400">{{ $it->jenis }} / {{ $it->kategori }} / {{ $it->sub_kategori }}</div>
    </td>
    <td class="p-2 font-mono text-xs">{{ $it->label ?: '-' }}</td>
    <td class="p-2 font-mono text-xs">{{ $it->sku ?: '-' }}</td>
    <td class="p-2">{{ $supplierNama[$it->supplier_id] ?? '-' }}</td>
    <td class="p-2">{{ $it->satuan }} · isi {{ $it->isi }}@if($it->isi_jual && $it->isi_jual != $it->isi)<div class="text-xs text-gray-500">jual: {{ $it->satuan_jual }} isi {{ $it->isi_jual }}</div>@endif</td>
    <td class="p-2 text-right">
        <form id="f-setuju-{{ $it->id }}" action="{{ route('persetujuan-item.setujui', $it->id) }}" method="POST">@csrf</form>
        <input form="f-setuju-{{ $it->id }}" type="number" min="0" step="any" name="harga_beli" value="{{ $it->harga_beli_awal !== null ? (float) $it->harga_beli_awal : '' }}"
               class="js-beli border rounded px-2 py-1 w-32 text-right" placeholder="Harga Beli" required>
        <div class="js-notif text-[11px] mt-1"></div>
    </td>
    <td class="p-2 text-right font-medium js-jual">{{ $pv['jual'] > 0 ? 'Rp ' . number_format($pv['jual'], 0, ',', '.') : '-' }}
        <div class="text-[11px] font-normal text-gray-400">×{{ rtrim(rtrim(number_format($pv['pengali'], 2, ',', ''), '0'), ',') }}, dibulatkan 1.000, ×isi {{ $pv['isi'] }}</div>
    </td>
    <td class="p-2">
        <select form="f-setuju-{{ $it->id }}" name="role" class="border rounded px-2 py-1">
            <option value="">(kosong)</option>
            @foreach(['jual' => 'Jual', 'stock' => 'Stock', 'tidak_dijual' => 'Tidak dijual'] as $v => $l)
                <option value="{{ $v }}">{{ $l }}</option>
            @endforeach
        </select>
    </td>
    <td class="p-2">
        <div class="flex gap-2">
            <button form="f-setuju-{{ $it->id }}" type="submit" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded disabled:opacity-40 disabled:cursor-not-allowed" @if(!($adaBukti ?? true)) disabled title="Wadah belum punya bukti" @endif
                    onclick="return setujuiItem(this)">Setujui</button>
            <form action="{{ route('persetujuan-item.tolak', $it->id) }}" method="POST" onsubmit="return tolakItem(this)">
                @csrf
                <input type="hidden" name="catatan" value="">
                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded">Tolak</button>
            </form>
        </div>
        <div class="text-[11px] text-gray-400 mt-1">dibuat {{ optional($it->created_at)->format('d/m/Y H:i') }}</div>
    </td>
</tr>
