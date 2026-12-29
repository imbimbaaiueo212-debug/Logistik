@php $aktif = $aktif ?? ''; $pid = isset($periode) && $periode ? $periode->id : null; @endphp
<div class="flex gap-2 flex-wrap text-sm">
    @foreach([
        'index'   => ['Rekap per Stokis', route('souvenir.index', array_filter(['periode' => $pid]))],
        'riwayat' => ['Riwayat Serah Terima', route('souvenir.riwayat', array_filter(['periode' => $pid]))],
        'sinkron' => ['Ambil dari Rekap Unit Aktif', route('souvenir.sinkron')],
    ] as $k => [$label, $url])
        <a href="{{ $url }}" class="px-4 py-2 rounded-xl font-semibold {{ $aktif === $k ? 'bg-navy-700 text-white' : 'bg-white border border-navy-950/15 text-navy-950' }}">{{ $label }}</a>
    @endforeach
</div>
