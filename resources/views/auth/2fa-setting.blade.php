<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keamanan 2FA - biMBA Logistik</title>
    @include('auth.partials.gaya-2fa')
</head>
<body>
<div class="kartu">
    <h1>Keamanan 2FA</h1>

    @if (session('success')) <div class="ok">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="salah">{{ $errors->first() }}</div> @endif

    @if ($cadangan)
        <p><b>Simpan kode cadangan ini sekarang.</b> Hanya ditampilkan sekali; tiap kode bisa dipakai satu kali bila HP hilang.</p>
        <div class="cadangan">
            @foreach ($cadangan as $k) <div class="kunci">{{ $k }}</div> @endforeach
        </div>
        <hr>
    @endif

    @if ($aktif)
        <p>Status: <b style="color:#166534">AKTIF</b>. Sisa kode cadangan: {{ $sisa }}.</p>

        <form method="POST" action="{{ route('2fa.cadangan') }}">
            @csrf
            <input type="password" name="password" required placeholder="Password Anda" autocomplete="current-password">
            <button type="submit" class="abu">Buat kode cadangan baru</button>
        </form>
        <hr>
        <form method="POST" action="{{ route('2fa.matikan') }}" onsubmit="return confirm('Matikan 2FA?')">
            @csrf
            <input type="password" name="password" required placeholder="Password Anda" autocomplete="current-password">
            <button type="submit" class="merah">Matikan 2FA</button>
        </form>

    @elseif ($secret)
        <ol>
            <li>Buka Google Authenticator di HP, pilih tambah akun, lalu scan QR ini.</li>
            <li>Masukkan 6 digit yang muncul.</li>
        </ol>
        <div id="qr"></div>
        <p>Tidak bisa scan? Ketik kunci ini manual:</p>
        <div class="kunci">{{ trim(chunk_split($secret, 4, ' ')) }}</div>

        <form method="POST" action="{{ route('2fa.aktifkan') }}">
            @csrf
            <input type="text" name="kode" inputmode="numeric" autocomplete="one-time-code" required placeholder="Kode 6 digit">
            <button type="submit">Aktifkan 2FA</button>
        </form>

        @include('auth.partials.qrcode-lib')
        <script>
            var qr = qrcode(0, 'M');
            qr.addData(@json($uri));
            qr.make();
            document.getElementById('qr').innerHTML = qr.createSvgTag(4, 8);
        </script>

    @else
        <p>Status: <b>belum aktif</b>. Dengan 2FA, login butuh password <b>dan</b> kode dari HP Anda.</p>
        <form method="POST" action="{{ route('2fa.mulai') }}">
            @csrf
            <input type="password" name="password" required placeholder="Password Anda" autocomplete="current-password">
            <button type="submit">Mulai aktifkan</button>
        </form>
    @endif

    <p style="text-align:center"><a href="{{ route('home') }}">Kembali ke Home</a></p>
</div>
</body>
</html>
