# Tailwind hasil build

Semua halaman memakai `public/assets/css/tailwind.css` (menggantikan `cdn.tailwindcss.com`).
File itu dibuat dari kelas yang tertulis di view/PHP. Kalau menambah kelas Tailwind baru di sebuah halaman,
jalankan `tools/tailwind/build.sh` lalu unggah ulang `public/assets/css/tailwind.css`.
Gejalanya kalau lupa: elemen baru tampil polos/tanpa warna.
Konfigurasi (warna navy/rust/canvas, font poppins, bayangan card) ada di `tailwind.config.js`.
Versi Tailwind: 3.4.17 (sama dengan CDN lama).
