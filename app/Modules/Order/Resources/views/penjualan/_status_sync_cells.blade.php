{{-- Tiga kolom status: biMBA Shop (murni), Kasdana (murni), Sync (dihitung program; admin boleh menaikkan on-hold non-Kasdana). --}}
@php
    $ssSync   = $item->status_sync ?? null;
    $ssShop   = $item->status_shop ?? null;
    $ssKasdana = $item->status_kasdana ?? null;
    $ssAdmin  = auth()->check() && auth()->user()->isAdmin();
    $ssSetuju = isset($persetujuan) ? $persetujuan->get(trim((string) ($item->id_pesan ?? ''))) : null;
    $ssWarna  = [
        'proses'         => 'bg-emerald-100 text-emerald-700',
        'selesai'        => 'bg-blue-100 text-blue-700',
        'menunggu'       => 'bg-gray-100 text-gray-700',
        'menunggu_admin' => 'bg-amber-100 text-amber-800',
        'batal'          => 'bg-red-100 text-red-700',
    ];
@endphp
<td class="px-4 py-3">
    @if($ssShop)
        <span class="inline-block px-3 py-1 rounded-xl text-sm font-semibold bg-gray-100 text-gray-700">{{ $ssShop }}</span>
    @else
        <span class="text-gray-400">-</span>
    @endif
</td>
<td class="px-4 py-3">
    @if($ssKasdana)
        <span class="inline-block px-3 py-1 rounded-xl text-sm font-semibold {{ in_array(strtoupper($ssKasdana), ['SUCCESS','SETTLED']) ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700' }}">{{ $ssKasdana }}</span>
    @else
        <span class="text-gray-400">-</span>
    @endif
</td>
<td class="px-4 py-3 whitespace-nowrap">
    @if($ssSync)
        <span class="inline-block px-3 py-1 rounded-xl text-sm font-semibold {{ $ssWarna[$ssSync] ?? 'bg-gray-100 text-gray-700' }}">
            {{ \App\Modules\Import\Support\StatusSync::label($ssSync) }}
        </span>
    @else
        <span class="text-gray-400" title="Belum dihitung: jalankan php artisan shop:sync-status">-</span>
    @endif

    @if($ssAdmin && $ssSync === 'menunggu_admin')
        <div class="mt-2 flex items-center gap-2">
            <input type="checkbox" class="cb-sync w-4 h-4" value="{{ $item->id_pesan }}" title="Pilih untuk diproses massal">
            <button type="button" class="btn-proses-sync text-xs bg-amber-500 hover:bg-amber-600 text-white px-3 py-1 rounded-lg font-semibold"
                    data-id="{{ $item->id_pesan }}">Proses</button>
        </div>
    @endif

    @if($ssSetuju)
        <div class="mt-1 text-xs text-gray-500">
            Diubah oleh {{ $ssSetuju->oleh_nama ?: 'admin' }} · {{ \Carbon\Carbon::parse($ssSetuju->updated_at ?? $ssSetuju->created_at)->format('d/m/Y H:i') }}
            @if($ssSetuju->catatan)<br><span class="italic">{{ $ssSetuju->catatan }}</span>@endif
        </div>
    @endif
</td>
