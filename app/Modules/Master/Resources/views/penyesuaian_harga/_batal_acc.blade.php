{{-- Pembatalan ACC. Butuh: $aksi (URL), $judul, $keterangan --}}
<form method="POST" action="{{ $aksi }}" class="mt-3 border-t border-gray-100 pt-3 flex flex-wrap items-center gap-2"
      onsubmit="return confirm('{{ $judul }}? {{ $keterangan }}')">
    @csrf
    <input type="text" name="alasan" placeholder="Alasan pembatalan" required minlength="5" maxlength="200" class="border border-gray-300 rounded-xl px-3 py-2 text-sm w-72">
    <button class="bg-white border border-red-600 text-red-700 px-4 py-2 rounded-xl text-sm">{{ $judul }}</button>
    <span class="w-full text-[11px] text-gray-500">{{ $keterangan }}</span>
</form>
