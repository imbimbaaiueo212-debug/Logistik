{{-- Tab pindah sumber untuk halaman QC / Packing / Ekspedisi DLC, EBT, INV, BSS, Logistik.
     Parameter: $sumber (kode sumber aktif), $rute (nama route daftar, menerima {sumber}). --}}
<div class="flex flex-wrap items-center gap-2 mb-5">
    @foreach(\App\Modules\Order\Support\SumberAlur::tab() as $kode => $teks)
        <a href="{{ route($rute, $kode) }}"
           class="px-4 py-2 rounded-2xl text-sm font-semibold border transition-all {{ $sumber === $kode ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
            {{ $teks }}
        </a>
    @endforeach
</div>
