<div style="font-family: Arial, sans-serif; font-size: 14px; color: #111; max-width: 700px;">
    @if(file_exists(public_path('images/kop-surat.png')))
        <div style="text-align:center; margin-bottom:10px;"><img src="{{ url('images/kop-surat.png') }}" alt="biMBA AIUEO" width="600" style="width:600px; max-width:100%;"></div>
    @elseif(!empty($kopPath) && isset($message))
        <div style="text-align:center; margin-bottom:10px;"><img src="{{ $message->embed($kopPath) }}" alt="biMBA AIUEO" width="600" style="width:600px; max-width:100%;"></div>
    @endif

    <p style="font-weight:bold; font-size:17px; margin:0 0 10px 0;">{{ $judul }} {{ $nomor }}</p>

    <table cellpadding="2" cellspacing="0" style="border-collapse:collapse; font-size:14px;">
        <tr><td width="86">Tgl Order</td><td>: {{ $tanggalPanjang }}</td></tr>
        <tr><td>Kepada</td><td>: {{ $kepada }}</td></tr>
        <tr><td>Dari</td><td>: {{ $dari }}</td></tr>
    </table>

    <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse; margin-top:14px; font-size:13px;">
        <tr style="background:#eee;">
            <th style="border:1px solid #999;" width="34">No</th>
            <th style="border:1px solid #999;">Produk</th>
            <th style="border:1px solid #999;" width="70">Label</th>
            <th style="border:1px solid #999;" width="56">Qty</th>
            <th style="border:1px solid #999;" width="86">Harga</th>
            <th style="border:1px solid #999;" width="100">Subtotal</th>
        </tr>
        @foreach($baris as $b)
        <tr>
            <td style="border:1px solid #999; text-align:center;">{{ $b['no'] }}</td>
            <td style="border:1px solid #999;">{{ $b['produk'] }}</td>
            <td style="border:1px solid #999; text-align:center;">{{ $b['label'] }}</td>
            <td style="border:1px solid #999; text-align:right;">{{ number_format($b['qty'], 0, ',', '.') }}</td>
            <td style="border:1px solid #999; text-align:right;">{{ number_format($b['harga'], 0, ',', '.') }}</td>
            <td style="border:1px solid #999; text-align:right;">{{ number_format($b['subtotal'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
        <tr>
            <td colspan="5" style="border:1px solid #999; text-align:right;"><b>Total</b></td>
            <td style="border:1px solid #999; text-align:right;"><b>Rp {{ number_format($total, 0, ',', '.') }}</b></td>
        </tr>
    </table>

    <p style="margin:16px 0 4px 0;">Dokumen lengkap (PDF dan Excel) ada di lampiran.</p>

    <p style="margin: 18px 0;">
        <a href="{{ $linkSetuju }}" style="background:#16a34a;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;">Setujui</a>
        &nbsp;
        <a href="{{ $linkTolak }}" style="background:#dc2626;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;">Tolak</a>
    </p>
    <p style="font-size:12px;color:#666;">Tombol di atas membuka aplikasi Logistik dan Anda perlu login terlebih dulu. Keputusan baru berlaku setelah Anda menekan konfirmasi di halaman itu, dan hanya bisa diambil sekali.</p>
    <p>Terima kasih.<br>Logistik biMBA AIUEO</p>
</div>
