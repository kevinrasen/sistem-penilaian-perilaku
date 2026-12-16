# Tangkapan layar untuk skripsi (D6)

Berkas `.png` di folder ini **tidak di-commit** (lihat `.gitignore`), karena bisa dibuat ulang kapan saja dan ukurannya sekitar 4 MB per pengambilan. Daftar dan keterangan setiap gambar ada di `DAFTAR.md`.

Room LaTeX menyalin gambar dari folder ini ke folder gambar skripsi.

## Cara membuat ulang

Jalankan dari root repo (Git Bash). Database yang dipakai adalah SQLite terpisah, sehingga database kerja (MySQL) tidak tersentuh.

```bash
DEMO="$TEMP/sikap-demo.sqlite"
rm -f "$DEMO" && touch "$DEMO"
export DB_CONNECTION=sqlite DB_DATABASE="$DEMO" SESSION_DRIVER=file CACHE_STORE=file

# Pastikan output-nya "sqlite" sebelum lanjut. Kalau bukan, berhenti: migrate:fresh akan menghapus database lain.
php artisan tinker --execute='echo config("database.default");'

php artisan migrate:fresh --seed --seeder=ThesisDemoSeeder --force
npx vite build
php artisan serve --port=8765 &     # biarkan berjalan
python docs/draf-skripsi/screenshots/capture.py
```

Prasyarat Python: `pip install playwright` lalu `playwright install chromium`.

## Catatan

- Seluruh nama, email, dan NIP adalah data sintetis dari `ThesisDemoSeeder`, jadi aman ditampilkan di skripsi. Tanggal di layar mengikuti tanggal saat pengambilan.
- Skrip ini mengubah data demo (mengirim pengingat dan membuat pratinjau impor). Karena itu, gunakan database yang baru di-seed setiap kali mengambil ulang.
- Resolusi desktop 1440 px. Halaman panjang diambil utuh dengan sidebar ikut memanjang. Gambar ponsel lebarnya 390 px.
- Branding "BKPSDM KOTA BEKASI" sengaja dibiarkan (keputusan W12).
- Bila website berubah (alur 1), ambil ulang lalu beri tahu room LaTeX gambar mana yang berubah.
