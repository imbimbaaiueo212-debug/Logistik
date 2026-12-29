<div style="font-family: Arial, sans-serif; font-size: 14px; color: #111;">
    <p>
        Quotation <b>{{ $nomor }}</b> untuk supplier <b>{{ $supplier }}</b>
        telah
        @if($aksi === 'approve')
            <b style="color:#16a34a;">DISETUJUI</b>
        @else
            <b style="color:#dc2626;">DITOLAK</b>
        @endif
        oleh {{ $oleh }} pada {{ $waktu }}.
    </p>
    @if($catatan !== '')
        <p>Catatan: {{ $catatan }}</p>
    @endif

    @if($aksi === 'approve')
        @if(!empty($po))
            <p>Purchase Order <b>PO #{{ $po->id }}</b> sudah dibuat otomatis dengan harga sesuai quotation.</p>
        @else
            <p style="color:#b91c1c;">PO belum berhasil dibuat otomatis: {{ $poError }}. Buat dari menu Quotation dengan tombol Convert PO.</p>
        @endif
        <p>Lampiran: quotation versi disetujui (PDF dan Excel){{ $adaTtd ? ' lengkap dengan tanda tangan.' : '.' }}</p>
        @if(!$adaTtd)
            <p style="color:#b45309;">Catatan: file tanda tangan belum ditemukan di server, jadi lampiran belum memuat tanda tangan.</p>
        @endif
    @endif

    <p>Status di aplikasi Logistik sudah diperbarui.</p>
</div>
