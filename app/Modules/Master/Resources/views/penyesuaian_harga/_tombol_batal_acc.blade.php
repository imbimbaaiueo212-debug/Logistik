{{-- Tombol Batalkan ACC (Beli atau Jual, mengikuti halaman yang dibuka). Cukup di-include, butuh $batch. --}}
@if(auth()->user()->isAdmin())
    @php
        // tiap halaman hanya mengurus tahapnya sendiri
        $halJual = request()->routeIs('penyesuaian-harga-jual.*');
        $kodeTahap = $batch->statusTahap($halJual ? 'jual' : 'beli')['kode'];
    @endphp
    @if($batch->status === 'ditolak' && $kodeTahap !== 'acc')
        @php
            $adaLebihBaru = $batch->newQuery()->where('id', '>', $batch->id)->where('status', '!=', 'ditolak')->exists();
        @endphp
        @include('master::penyesuaian_harga._batal_acc', [
            'aksi'       => route('penyesuaian-harga.batal-tolak', $batch->id),
            'judul'      => 'Batalkan Penolakan',
            'keterangan' => 'Import dibuka lagi dan menunggu ACC, harga belum berubah.' . ($adaLebihBaru ? ' PERHATIAN: sudah ada perubahan harga yang lebih baru. Kalau import lama ini di-ACC, harga baru bisa tertimpa.' : ''),
        ])
    @elseif($halJual)
        @if($kodeTahap !== 'menunggu')
            @include('master::penyesuaian_harga._batal_acc', [
                'aksi'       => route('penyesuaian-harga-jual.batal-acc', $batch->id),
                'judul'      => 'Batalkan ACC Jual',
                'keterangan' => 'Harga jual kembali ke harga sebelum ACC Jual. Harga beli tidak berubah. Role produk tidak ikut dikembalikan.',
            ])
        @endif
    @elseif($kodeTahap !== 'menunggu')
        @include('master::penyesuaian_harga._batal_acc', [
            'aksi'       => route('penyesuaian-harga.batal-acc', $batch->id),
            'judul'      => 'Batalkan ACC Beli',
            'keterangan' => 'Harga beli kembali ke harga sebelum ACC, lalu bisa diperbaiki dan di-ACC ulang.',
        ])
    @endif
@endif
