<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi 2FA - biMBA Logistik</title>
    @include('auth.partials.gaya-2fa')
</head>
<body>
<div class="kartu">
    <h1>Verifikasi 2 langkah</h1>
    <p>Masukkan 6 digit dari aplikasi Authenticator di HP Anda. Bila HP tidak ada, masukkan salah satu kode cadangan.</p>

    @error('kode') <div class="salah">{{ $message }}</div> @enderror

    <form method="POST" action="{{ route('2fa.verify') }}">
        @csrf
        <input type="text" name="kode" autocomplete="one-time-code" autofocus required placeholder="Kode 6 digit">
        <label style="display:block;font-size:14px;margin:8px 0">
            <input type="checkbox" name="percaya" value="1" style="width:auto;margin:0 6px 0 0">
            Jangan tanya lagi di perangkat ini selama {{ \App\Support\PerangkatTepercaya::HARI }} hari
        </label>
        <button type="submit">VERIFIKASI</button>
    </form>

    <p style="text-align:center"><a href="{{ route('login') }}">Kembali ke login</a></p>
</div>
</body>
</html>
