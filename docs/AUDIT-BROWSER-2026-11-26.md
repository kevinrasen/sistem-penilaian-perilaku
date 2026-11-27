# Pemulihan jalur audit browser

26 November 2026. Computer Use bawaan gagal dengan pesan native pipe unavailable. Jalur resmi alternatif @oai/sky melalui node_repl juga menghasilkan error yang sama. Proses codex yang teramati berasal dari ekstensi VS Code; observasi ini merupakan petunjuk lingkungan, bukan bukti penyebab definitif kegagalan native host.

## Jalur yang berhasil

Playwright dengan Edge headless berhasil menjalankan browser terisolasi. Paket playwright dan @axe-core/playwright dipasang di `%LOCALAPPDATA%/Temp/sikap-ui-audit`; dependency proyek tidak diubah. Tidak menghubungkan browser pribadi atau menyalin cookie/password. Tidak diperlukan download browser tambahan karena Edge sudah terpasang.

Script: `%LOCALAPPDATA%/Temp/sikap-ui-audit/audit.cjs`.
Jalankan: `node audit.cjs` dari folder tersebut saat server lokal aktif.
Hasil JSON dan screenshot: subfolder `results`.

## Pemeriksaan aktual

| Halaman/alur | Viewport | Hasil |
|---|---|---|
| Landing | 390x900, 1366x900 | HTTP 200, tidak ada error JavaScript, lebar dokumen sama dengan viewport |
| Login | 390x900, 1366x900 | HTTP 200, tidak ada error JavaScript, lebar dokumen sama dengan viewport |
| Login dengan akun sintetis tidak valid | Kedua viewport | Pesan gagal terlihat dan password tidak diisi ulang |
| axe WCAG 2 A/AA, 2.1 AA, 2.2 AA | Landing/login kedua viewport | Tidak ada pelanggaran terdeteksi |

Screenshot landing desktop/mobile dan login mobile diperiksa langsung. Layout utama tersusun, tombol dan form terlihat, teks mobile membungkus di dalam halaman. Pada mobile landing, konten hero/fitur memerlukan scroll; tidak semua konten dipaksakan dalam satu viewport.

## Batas

Hasil axe bukan sertifikasi aksesibilitas. Belum walkthrough login berhasil tiga peran, dashboard internal, zoom, keyboard lengkap, NVDA, jaringan gagal, atau transaksi pada data sintetis. Tidak ada akun dibuat, password diubah, atau penilaian dikirim pada database aktif. Dua percobaan login memakai email sintetis yang tidak valid.

Koneksi native Computer Use belum dipulihkan. Namun kegagalan transport ini tidak lagi menghalangi audit browser otomatis aplikasi lokal dengan sesi uji terpisah. Untuk melanjutkan ke halaman internal, gunakan akun uji yang tersedia secara sah atau siapkan lingkungan uji terisolasi, tanpa mengambil sesi pribadi pengguna.
