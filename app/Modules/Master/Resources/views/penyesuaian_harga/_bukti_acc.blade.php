{{-- Tanggal ACC (manual) + bukti ACC bertanda tangan, per tahap yang sudah di-ACC. Variabel dari halaman induk: $batch, $inp --}}
@php
    $tahapAcc = [];
    if ($batch->acc_beli_at) {
        $tahapAcc['beli'] = ['ACC Beli', $batch->tanggal_acc_beli, $batch->files->firstWhere('jenis', 'bukti_acc_beli')];
    }
    if ($batch->published_at) {
        $tahapAcc['jual'] = ['ACC Jual', $batch->tanggal_acc_jual, $batch->files->firstWhere('jenis', 'bukti_acc_jual')];
    }
@endphp
@if($tahapAcc)
    <div class="mt-2 space-y-1">
        @foreach($tahapAcc as $kode => [$label, $tgl, $bukti])
            <div class="text-xs text-gray-700">
                <b>{{ $label }}</b>: tanggal ACC
                @if($tgl) <b>{{ $tgl->format('d/m/Y') }}</b> @else <span class="text-amber-700">belum diisi</span> @endif
                &middot; Bukti ACC:
                @if($bukti)
                    <a href="{{ route('penyesuaian-harga.berkas', [$batch->id, $bukti->id]) }}" target="_blank" class="text-[#E85D2A] underline">{{ $bukti->nama }}</a>
                @else
                    <span class="text-amber-700">belum diupload</span>
                @endif
                <details class="inline-block align-top ml-1">
                    <summary class="cursor-pointer text-[#162749] underline">ubah / upload</summary>
                    <form method="POST" action="{{ route('penyesuaian-harga.bukti-acc', $batch->id) }}" enctype="multipart/form-data" class="mt-1 flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="tahap" value="{{ $kode }}">
                        <input type="date" name="tanggal_acc" value="{{ $tgl?->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" class="{{ $inp }}">
                        <input type="file" name="bukti_acc" accept=".pdf,.jpg,.jpeg,.png" class="{{ $inp }}">
                        <button class="bg-[#162749] text-white px-3 py-2 rounded-xl text-xs">Simpan</button>
                    </form>
                </details>
            </div>
        @endforeach
        <div class="text-[11px] text-gray-400">Bukti ACC: dokumen yang sudah bertanda tangan (PDF/JPG/PNG, maks 10 MB). Saat ini belum wajib; upload baru menggantikan file lama.</div>
    </div>
@endif
