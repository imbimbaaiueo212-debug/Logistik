# Modul Souvenir

Rekap dan transaksi serah terima souvenir untuk Unit Aktif yang dititipkan di Stokis.

- Daftar unit + stokis penitip diambil dari Rekap Unit Aktif (OrderManual), tanpa Excel -> periode (mis. KLD27).
- Rekap per stokis: unit, souvenir, diserahkan, sisa, progres.
- Serah terima per unit / massal (bisa sebagian), dicatat sebagai transaksi dengan penerima dan tanggal.
- Transaksi bisa dibatalkan (jumlah dihitung ulang dari transaksi yang sah).
- Cetak: daftar pengambilan per stokis, bukti serah terima per transaksi. Export Excel 3 sheet.

Tabel: souvenir_periodes, souvenir_items, souvenir_serah_terimas (migration atau SQL 26).
Route: /souvenir (nama route souvenir.*). Akses lewat modul penjualan / pemesanan / distribusi (config/akses_modul.php).

## Link publik per stokis (tanpa login)
- Admin: buka halaman stokis -> kartu "Link untuk stokis" -> Buat link (PIN & masa berlaku opsional).
- Publik: `/souvenir-stokis/{token}` (token acak 48 karakter). Hanya unit stokis itu yang tampil; stokis bisa mencatat serah terima + tanda tangan, tidak bisa membatalkan.
- Dibebaskan dari login lewat `WajibLogin::BEBAS` ('souvenir-stokis/*'). Link salah/mati/kedaluwarsa = 404. Throttle per IP, PIN 6x/menit.
- Mencabut akses: tombol Matikan atau Ganti link.
