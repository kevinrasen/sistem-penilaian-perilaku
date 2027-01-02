# Rancangan Manual Book SIKAP

Rancangan isi buku petunjuk penggunaan SIKAP untuk pengguna di DISKOMINFOSTANDI Kota Bekasi. Struktur mengikuti contoh Manual Book SIPDA (Diskominfostandi, 2026): bagian umum untuk semua pengguna dulu, lalu satu bab per peran, supaya langkah yang sama tidak ditulis berulang.

Status: rancangan, disusun 2027-01-02 dari kode di branch `main`. Nama menu dan tombol di bawah diambil dari tampilan saat ini.

## Keputusan yang perlu diambil sebelum menulis

1. **Super Admin BKPSDM: diputuskan 2027-01-02, menjadi Lampiran C.** Bab utama memuat Pegawai, Pimpinan, dan Admin OPD. Lampiran C dilepas untuk versi skripsi dan disertakan untuk demo ke mentor atau BKPSDM. Jika lingkup multi-OPD masuk skripsi, Lampiran C dinaikkan menjadi bab.
2. **Alamat sistem: diputuskan 2027-01-02, memakai situs demo yang online.** Alamatnya tidak ditulis di repo ini; isi langsung di berkas manual (Identitas Dokumen dan 2.1 Membuka Sistem).
3. **Format akhir.** Usulan: ditulis sebagai dokumen (Word atau Google Docs) agar mudah direvisi, lalu diekspor ke PDF. Bisa juga dibuat dengan skrip seperti kuesioner UAT.
4. **Penyusun dan riwayat revisi.** Nama penyusun dan tanggal versi diisi pengguna.

## Perbedaan penting dengan SIPDA

| Hal | SIPDA | SIKAP |
|---|---|---|
| Registrasi akun | Ada, lalu disetujui Admin | Tidak ada. Akun dibuat Admin OPD di Data Pegawai atau lewat impor Excel |
| Login | Email, password, Math Captcha | Email dan password. Setelah 10 percobaan per menit, sistem menolak sementara (halaman 429) |
| Ganti kata sandi | Tidak dibahas | Pegawai, Pimpinan, dan Admin OPD tidak bisa mengganti kata sandi sendiri; hubungi Admin (Admin OPD menghubungi Super Admin). Email bisa diubah di Profil Saya |
| Alur data | Input, validasi, approved | Periode dibuka, pegawai menilai rekan sesuai jenjang, periode ditutup, hasil dibaca di Visualisasi dan Laporan |
| Hapus data | Ada tombol Hapus pengguna | Pegawai dinonaktifkan (saklar Akun Aktif), tidak dihapus |

## Kerangka isi

### Halaman awal

- Sampul: Manual Book SIKAP, Sistem Informasi Penilaian Perilaku Pegawai, DISKOMINFOSTANDI Kota Bekasi, versi, tahun.
- Identitas Dokumen (tabel): judul, nama aplikasi, instansi, pengguna (Pegawai, Pimpinan, Admin OPD), tujuan dokumen, alamat sistem, catatan.
- Riwayat Revisi (tabel): versi, tanggal, uraian perubahan, penyusun.
- Daftar Isi.

### 1. Pendahuluan

- 1.1 Tujuan Manual Book: memahami cara memakai SIKAP sesuai peran; bahan pelatihan dan serah terima; lampiran dokumentasi implementasi skripsi.
- 1.2 Ruang Lingkup: akses dan akun, penilaian perilaku oleh pegawai, pemantauan dan laporan oleh pimpinan, pengelolaan data acuan oleh Admin OPD.
- 1.3 Istilah (tabel, baru dibanding SIPDA karena SIKAP punya banyak istilah khusus):

  | Istilah | Arti di SIKAP |
  |---|---|
  | Periode penilaian | Rentang waktu penilaian. Status: Draft, Dibuka, Ditutup, Diarsipkan. Penilaian hanya bisa dikirim saat periode Dibuka dan tanggal hari ini ada di rentangnya |
  | Instrumen penilaian | Daftar butir pertanyaan beserta skala dan batas kategori. Satu versi terbit dipakai per periode |
  | Aspek dan butir | Aspek mengelompokkan butir pertanyaan. Semua butir berbobot sama |
  | Jenjang | Kepala Dinas, Kepala Bidang, Staf. Pegawai menilai rekan dengan selisih paling banyak satu jenjang, di bidang yang sama (kecuali Kepala Dinas), bukan diri sendiri |
  | Kategori | Rendah, Sedang, Tinggi, dari batas pada versi instrumen |
  | Rekomendasi Kenaikan Jabatan | Pendapat Ya/Tidak dari penilai. Bukan keputusan, dicatat terpisah dari skor |

### 2. Panduan Umum (semua pengguna)

- 2.1 Membuka Sistem: peramban, alamat, halaman awal. Gambar: halaman awal.
- 2.2 Kebutuhan Perangkat (tabel): peramban modern, koneksi, akun dari Admin. Tampilan bisa dibuka di ponsel.
- 2.3 Akun Pengguna: akun dibuat Admin OPD; tidak ada registrasi mandiri; lupa kata sandi hubungi Admin.
- 2.4 Login: isi email dan password, klik Masuk, diarahkan ke Dashboard sesuai peran. Pesan gagal: "Email atau Password salah." Gambar: login, login gagal.
- 2.5 Mengenal Tampilan: sidebar, nama menu per peran, banner, judul halaman. Gambar: tampilan dengan penanda bagian.
- 2.6 Profil Saya: melihat data diri, mengganti foto, mengganti email (wajib isi kata sandi saat ini). Kata sandi tidak bisa diganti dari sini. Gambar: Profil Saya.
- 2.7 Hak Akses Pengguna (tabel):

  | Peran | Menu |
  |---|---|
  | Staf dan Kepala Bidang | Dashboard, Penilaian Perilaku, Riwayat Penilaian, Profil Saya |
  | Kepala Dinas (Pimpinan) | Menu Staf, ditambah Visualisasi Penilaian dan Laporan Penilaian (baca saja) |
  | Admin OPD | Dashboard, Data Pegawai, Impor Data Pegawai, Bidang, Periode Penilaian, Monitoring Penilaian, Instrumen Penilaian, Visualisasi Penilaian, Laporan Penilaian, Log Aktivitas, Profil Saya |

- 2.8 Logout: tombol Keluar. Sesi juga berakhir saat peramban ditutup. Gambar: tombol Keluar.

### 3. Panduan Pegawai (Staf, Kepala Bidang, Kepala Dinas)

- 3.1 Dashboard Pegawai: tugas penilaian dan progres pada periode aktif. Gambar.
- 3.2 Memilih Pegawai yang Dinilai: menu Penilaian Perilaku menampilkan rekan sesuai aturan jenjang; pegawai yang sudah dinilai ditandai. Gambar: daftar target.
- 3.3 Mengisi Form Penilaian Perilaku: isi semua butir, pilih Rekomendasi Kenaikan Jabatan (Ya/Tidak), kirim. Penilaian yang sudah dikirim tidak bisa diubah ("Anda sudah menilai pegawai ini."). Gambar: form, notifikasi berhasil.
- 3.4 Riwayat Penilaian: penilaian yang pernah dikirim, per periode. Gambar.

### 4. Panduan Pimpinan (Kepala Dinas)

- Pembuka: Kepala Dinas tetap menilai seperti pegawai (Bab 3), ditambah akses baca saja ke hasil penilaian OPD.
- 4.1 Dashboard Pimpinan: progres dan ringkasan hasil. Gambar.
- 4.2 Visualisasi Penilaian, tab OPD & Bidang: angka utama (Rata-rata Skor, Pegawai Dinilai, Laporan Valid, Pendapat Naik Jabatan), Rata-rata per Aspek, Komposisi Kategori Pegawai, Rata-rata per Bidang. Tabel komponen dan fungsinya, seperti tabel komponen dashboard di SIPDA. Gambar.
- 4.3 Visualisasi Penilaian, tab Per Pegawai: cari, urutkan, klik baris untuk membuka rincian; rincian membandingkan skor per aspek dengan rata-rata periode dan periode sebelumnya. Gambar: daftar, rincian.
- 4.4 Laporan Penilaian: filter (periode, bidang), tabel laporan, tombol Unduh (Excel, CSV, Cetak/PDF) dengan beda ketiganya. Rincian per penilai tidak ditampilkan untuk menjaga kerahasiaan penilai. Gambar: laporan, menu Unduh, halaman cetak.

### 5. Panduan Admin OPD

- Pembuka: Admin OPD mengelola data unitnya sendiri. Akun admin hanya dikelola Super Admin.
- 5.1 Data Pegawai
  - 5.1.1 Mencari dan menyaring pegawai (nama/NIP, bidang, jenjang, status akun).
  - 5.1.2 Menambah pegawai beserta akun.
  - 5.1.3 Mengubah data, jabatan, atau bidang.
  - 5.1.4 Menonaktifkan dan mengaktifkan akun (saklar Akun Aktif).
  - 5.1.5 Mengganti kata sandi pegawai.
  - Catatan: hanya akun Kepala Dinas, Kepala Bidang, dan Staf; akun admin bertuliskan "Dikelola Super Admin".
- 5.2 Impor Data Pegawai: unduh templat, isi, unggah, periksa pratinjau (kesalahan per baris), konfirmasi. Gambar: halaman impor, pratinjau.
- 5.3 Bidang: menambah bidang di unit. Gambar.
- 5.4 Instrumen Penilaian
  - 5.4.1 Membuat instrumen: skala, batas kategori, aspek, butir.
  - 5.4.2 Menerbitkan versi.
  - 5.4.3 Mengubah versi terbit: bisa selama belum dipakai periode; setelah dipakai, salin menjadi versi baru.
  - 5.4.4 Memensiunkan versi dan menonaktifkan instrumen.
- 5.5 Periode Penilaian: membuat periode, memilih versi instrumen, mengubah status Draft, Dibuka, Ditutup, Diarsipkan. Gambar: daftar, form.
- 5.6 Monitoring Penilaian: progres per pegawai, siapa yang belum menilai. Gambar.
- 5.7 Visualisasi dan Laporan Penilaian: sama dengan 4.2 sampai 4.4, ditambah rincian per penilai yang hanya tampil untuk Admin.
- 5.8 Log Aktivitas: daftar aktivitas dengan rincian perubahan akun (nilai sebelum dan sesudah). Gambar.

### 6. Alur Kerja Satu Periode Penilaian

Bagian baru (SIPDA tidak punya). Satu diagram alur lintas peran:

1. Admin OPD memperbarui Data Pegawai dan Bidang.
2. Admin OPD menerbitkan versi instrumen.
3. Admin OPD membuat periode dan membukanya.
4. Pegawai mengisi penilaian selama periode dibuka.
5. Admin OPD memantau lewat Monitoring Penilaian.
6. Admin OPD menutup periode.
7. Pimpinan membaca Visualisasi dan Laporan Penilaian; Admin OPD mengunduh laporan bila diperlukan.

### 7. Pesan Kesalahan dan Penanganan

| Kondisi | Penyebab umum | Tindakan |
|---|---|---|
| Login gagal | Email atau password salah, atau akun nonaktif | Periksa kembali; jika tetap gagal, hubungi Admin OPD |
| Terlalu banyak percobaan | Lebih dari 10 percobaan masuk dalam satu menit | Tunggu sebentar, lalu coba lagi |
| Tidak ada pegawai yang bisa dinilai | Tidak ada periode yang dibuka, atau tanggal di luar rentang periode | Hubungi Admin OPD |
| "Anda sudah menilai pegawai ini." | Penilaian untuk pegawai itu sudah dikirim pada periode ini | Lihat di Riwayat Penilaian |
| Kata sandi tidak dapat diganti | Penggantian kata sandi hanya lewat Admin | Hubungi Admin OPD |
| Akses ditolak (403) | Menu di luar hak akses peran | Gunakan menu sesuai peran |
| Visualisasi atau laporan kosong | Belum ada penilaian valid untuk filter yang dipilih | Ubah filter atau tunggu penilaian masuk |
| Sesi berakhir (419) | Halaman terbuka terlalu lama | Muat ulang halaman lalu masuk kembali |

Teks pesan di tabel ini perlu dicocokkan sekali lagi dengan tampilan saat manual ditulis.

### 8. Penutup

Satu paragraf: manual dipakai sesuai peran; pertanyaan dan kendala disampaikan ke Admin OPD.

### Lampiran

- Lampiran A. Daftar Gambar: nomor, nama, halaman.
- Lampiran B. Akun demo untuk pelatihan atau UAT (opsional; jangan dimuat di versi yang dibagikan ke publik).
- Lampiran C. Panduan Super Admin BKPSDM (dilepas untuk versi skripsi, lihat keputusan nomor 1): kelola OPD, akun Admin OPD, instrumen lintas OPD, laporan lintas OPD.

## Tangkapan layar

- Skrip `docs/draf-skripsi/screenshots/capture.py` sudah bisa mengambil tangkapan layar dengan data demo. Daftarnya (`DAFTAR.md`) masih memuat tampilan lama: pengingat di dashboard, radar di Visualisasi, dan nama "Rekap". Skrip perlu diperbarui sebelum dipakai untuk manual.
- Tambahan yang belum ada di skrip: tab OPD & Bidang, tab Per Pegawai dan rinciannya, menu Unduh di Laporan, halaman cetak, Profil Saya bagian akun, notifikasi berhasil kirim penilaian, tampilan umum dengan penanda bagian.
- Perkiraan jumlah gambar: 30 sampai 35.
