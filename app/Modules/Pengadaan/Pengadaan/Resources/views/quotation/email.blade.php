<div style="font-family: Arial, sans-serif; font-size: 13px; color: #111; max-width: 760px;">

    <p style="text-align:center; font-weight:bold; font-size:15px; margin:0 0 12px 0;">{{ $judul }}</p>

    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr>
            <td valign="top" width="62%">
                <p style="margin:0 0 6px 0;"><b>Periode: {{ $periode }}</b></p>
                <table cellpadding="2" cellspacing="0" style="border-collapse:collapse; font-size:13px;">
                    <tr><td width="82">No. Order</td><td width="10">:</td><td><b>{{ $nomor }}</b></td></tr>
                    <tr><td>Tgl Order</td><td>:</td><td><b>{{ $tanggalPanjang }}</b></td></tr>
                    <tr><td>Kepada</td><td>:</td><td><b>{{ $kepada }}</b></td></tr>
                    <tr><td>Dari</td><td>:</td><td><b>{{ $dari }}</b></td></tr>
                </table>
            </td>
            <td valign="top" width="38%">
                <table width="100%" cellpadding="5" cellspacing="0" style="border-collapse:collapse; border:1px solid #888; text-align:center;">
                    <tr><td style="border:1px solid #888; background:#eee;"><b>TANDA TANGAN</b></td></tr>
                    <tr><td style="border:1px solid #888; background:#eee;">Mengetahui</td></tr>
                    <tr><td style="border:1px solid #888; height:70px; color:#888;"><i>Menunggu persetujuan</i></td></tr>
                    <tr><td style="border:1px solid #888;">&nbsp;</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse; margin-top:14px; font-size:13px;">
        <tr style="background:#eee;">
            <th style="border:1px solid #888;" width="34">No</th>
            <th style="border:1px solid #888;" width="80">Label</th>
            <th style="border:1px solid #888;">Nama Produk</th>
            <th style="border:1px solid #888;" width="64">Jumlah</th>
            <th style="border:1px solid #888;" width="64">Satuan</th>
            <th style="border:1px solid #888;" width="60">Status</th>
        </tr>
        @foreach($baris as $b)
        <tr>
            <td style="border:1px solid #888; text-align:center;">{{ $b['no'] }}</td>
            <td style="border:1px solid #888; text-align:center;">{{ $b['label'] }}</td>
            <td style="border:1px solid #888;">{{ $b['produk'] }}</td>
            <td style="border:1px solid #888; text-align:right;">{{ number_format($b['qty'], 0, ',', '.') }}</td>
            <td style="border:1px solid #888; text-align:center;">{{ $b['satuan'] }}</td>
            <td style="border:1px solid #888; text-align:center;">Order</td>
        </tr>
        @endforeach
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
