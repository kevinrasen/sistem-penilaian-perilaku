# Black Box Testing BB-01 s.d. BB-22 (D10)

Folder ini berisi eksekusi Tabel 4.16 draf skripsi terhadap SIKAP yang sedang berjalan.

- `run_blackbox.py`: skrip pengujian.
- `HASIL.md`: tabel hasil (skenario, keluaran diharapkan, hasil aktual, status, bukti). Room LaTeX memindahkan isinya ke Tabel 4.16.
- `hasil.json`: isi yang sama dalam bentuk data.
- `BB-*.png`: tangkapan layar bukti. **Tidak di-commit** (lihat `.gitignore`); buat ulang dengan langkah di bawah.

## Cara kerja

Pengujian dilakukan dari luar sistem. Skrip membuka browser Chromium (Playwright), login dengan akun demo, lalu mengisi formulir atau mengirim permintaan HTTP yang sama dengan yang dikirim browser, termasuk token CSRF. Untuk skenario penolakan, skrip juga mengirim permintaan yang tidak bisa dibuat lewat tombol di layar, misalnya menilai diri sendiri atau `PUT` ke log aktivitas.

Hasil aktual tidak diambil dari tampilan saja. Skrip membaca database SQLite demo secara terpisah (hanya baca) untuk memastikan data benar-benar tersimpan atau tidak tersimpan. Angka rekap dan visualisasi dihitung ulang dengan rumus BAB 3 (rata-rata = jumlah skor / (jumlah laporan × jumlah butir), nilai konversi = rata-rata × pengali, pembulatan di akhir), lalu dibandingkan dengan angka yang ditampilkan.

BB-17 (kegagalan simpan di tengah transaksi) tidak bisa dipicu dari browser. Bagian itu memakai test otomatis `test_detail_failure_rolls_back_the_entire_assessment`, dan hasilnya dicatat apa adanya.

## Cara menjalankan ulang

Jalankan dari root repo (Git Bash). Database yang dipakai adalah SQLite terpisah, sehingga database kerja (MySQL) tidak tersentuh. Skrip ini menambah penilaian, pegawai, instrumen, dan periode, serta menutup periode berjalan. Karena itu, setiap kali menjalankan, mulai dari database yang baru di-seed.

```bash
DEMO="$TEMP/sikap-bb.sqlite"
rm -f "$DEMO" && touch "$DEMO"
export DB_CONNECTION=sqlite DB_DATABASE="$DEMO" SESSION_DRIVER=file CACHE_STORE=file

# Pastikan output-nya "sqlite" sebelum lanjut. Kalau bukan, berhenti: migrate:fresh akan menghapus database lain.
php artisan tinker --execute='echo config("database.default");'

php artisan migrate:fresh --seed --seeder=ThesisDemoSeeder --force
npx vite build
php artisan serve --port=8765 &     # biarkan berjalan
python docs/draf-skripsi/blackbox/run_blackbox.py --db "$DEMO"
```

Prasyarat Python: `pip install playwright` lalu `playwright install chromium`.

## Catatan

- Login dibatasi 10 percobaan per menit per IP (`throttle:10,1` di `routes/web.php`). Semua klien skrip memakai satu IP, jadi bila terkena HTTP 429, skrip menunggu sekitar satu menit lalu mengulang. Jeda ini wajar dan bukan kegagalan sistem. Satu putaran memakan waktu sekitar 2–4 menit.
- Putaran pertama menemukan pesan validasi bawaan Laravel masih berbahasa Inggris (BB-05). Ini sudah diperbaiki sebagai W14 di `docs/REVISI-SKRIPSI-SYNC.md`, dan `HASIL.md` berisi hasil setelah perbaikan.
- Seluruh nama dan email adalah data sintetis `ThesisDemoSeeder`. Tanggal di layar mengikuti tanggal saat pengujian dijalankan.
