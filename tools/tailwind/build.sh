#!/bin/sh
# Membangun ulang public/assets/css/tailwind.css dari semua view (jalankan di komputer/sandbox yang punya Node, bukan di Hostinger).
# Wajib diulang setiap ada kelas Tailwind BARU di view (mis. "bg-green-600", "w-[22rem]") yang belum pernah dipakai.
set -e
cd "$(dirname "$0")"
[ -d node_modules ] || npm i --no-save tailwindcss@3.4.17
npx tailwindcss -c tailwind.config.js -i in.css -o ../../public/assets/css/tailwind.css --minify
