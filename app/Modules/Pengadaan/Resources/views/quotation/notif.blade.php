<div style="font-family: Arial, sans-serif; font-size: 14px; color: #111;">
    <p>
        Purchase Request <b>{{ $nomor }}</b> untuk supplier <b>{{ $supplier }}</b>
        telah
        @if($aksi === 'approve')
            <b style="color:#16a34a;">DISETUJUI</b>
        @else
            <b style="color:#dc2626;">DITOLAK</b>
        @endif
        oleh {{ $oleh }} pada {{ $waktu }}.
    </p>
    <p>Total: <b>Rp {{ number_format($total, 0, ',', '.') }}</b></p>
    @if($catatan !== '')
        <p>Catatan: {{ $catatan }}</p>
    @endif

    @if($aksi === 'approve')
        <p>Token: <b style="letter-spacing:3px;">{{ $token }}</b>. Buat PO di menu Purchase Order dengan No PR <b>{{ $nomor }}</b> dan token ini.</p>
        <p>Lampiran: Purchase Request versi disetujui (PDF dan Excel){{ $adaTtd ? ' lengkap dengan tanda tangan.' : '.' }}</p>
        @if(!$adaTtd)
            <p style="color:#b45309;">Catatan: file tanda tangan belum ditemukan di server, jadi lampiran belum memuat tanda tangan.</p>
        @endif
    @endif

    <p>Status di aplikasi Logistik sudah diperbarui.</p>
</div>
