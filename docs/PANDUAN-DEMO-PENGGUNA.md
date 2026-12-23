# Panduan demo SIKAP untuk pengguna (BKPSDM)

Durasi sasaran 10–12 menit. Demo memakai data sintetis `MultiOpdDemoSeeder`: Super Admin BKPSDM dan tiga OPD (DISKOMINFOSTANDI, BKPSDM, DISDUKCAPIL), 55 akun, tanpa data pegawai nyata. Bedanya dengan [panduan demo dosen](PANDUAN-DEMO-DOSEN.md): demo ini dimulai dari sudut pandang pusat (semua OPD), baru masuk ke satu OPD.

## Persiapan

- **Tempat demo:** situs demo (alamat dibagikan terpisah, tidak ditulis di repo), atau lokal dengan `npm run dev:demo` di http://127.0.0.1:8001.
- **Akun** (password demo awal `password`; di situs demo, pakai password yang sudah diganti):

| Peran | Akun |
|---|---|
| Super Admin BKPSDM | `superadmin@sikap.test` |
| Admin OPD | `admin@sikap.test` (DISKOMINFOSTANDI), `admin.bkpsdm@sikap.test`, `admin.dukcapil@sikap.test` |
| Kadis (Pimpinan) | `kadis@sikap.test`, `kadis.bkpsdm@sikap.test`, `kadis.dukcapil@sikap.test` |
| Staf | `staff1.2@sikap.test`, `staff1.1.bkpsdm@sikap.test`, `staff1.1.dukcapil@sikap.test` |

- Periode "Semester Berjalan" dibuka di ketiga OPD dengan progres berbeda (sekitar 88% BKPSDM, 65% DISKOMINFOSTANDI, 33% DISDUKCAPIL), jadi pemantauan lintas OPD langsung terlihat kontras.
- Penilaian yang sudah dikirim tidak bisa diubah. Sebelum hari demo, kosongkan data latihan: lokal dengan `npm run demo:reset`; di situs demo, minta pengisian ulang database demo.
- Gunakan jendela browser terpisah (atau Incognito) untuk tiap peran. Login dibatasi 10 percobaan per menit.

## Alur presentasi

| Waktu | Akun | Tindakan | Hal yang dijelaskan |
|---|---|---|---|
| 0:00–0:40 | – | Landing → Masuk | Satu pintu masuk untuk semua pegawai; akun dibuat admin, tidak ada pendaftaran publik |
| 0:40–2:30 | Super Admin | Dashboard BKPSDM | Ringkasan semua OPD: OPD aktif, pegawai, tugas selesai; progres periode tiap OPD berdampingan |
| 2:30–3:30 | Super Admin | Perangkat Daerah → Tambah OPD, lalu Subunit | Pusat menambah OPD dan bidangnya; OPD dinonaktifkan, tidak dihapus, agar riwayat tetap ada |
| 3:30–4:30 | Super Admin | Data Pegawai (filter OPD) | Pusat melihat pegawai semua OPD dan bisa mengatur akun admin tiap OPD |
| 4:30–5:30 | Super Admin | Instrumen Penilaian | Instrumen bisa berlaku untuk semua OPD; dapat diedit sampai dipakai periode, sesudah itu dikunci agar laporan lama utuh |
| 5:30–6:30 | Super Admin | Monitoring Penilaian (pilih OPD) → Lihat hasil periode ini | Progres per penilai di tiap OPD; satu klik ke Laporan dengan filter yang sama |
| 6:30–7:30 | Super Admin | Laporan Penilaian → filter OPD → Unduh Excel | Laporan bisa dibaca per OPD dan diekspor sesuai tampilan |
| 7:30–8:30 | Admin OPD | Dashboard dan Data Pegawai | Admin OPD hanya melihat dan mengelola unitnya sendiri, tidak bisa membuka OPD lain |
| 8:30–10:00 | Staf | Penilaian Perilaku → pilih target → isi → kirim → Riwayat | Target ditentukan jenjang dan bidang; kiriman harus lengkap dan tidak bisa diubah |
| 10:00–11:00 | Kadis | Dashboard dan Laporan Penilaian | Pimpinan membaca hasil unitnya tanpa identitas penilai |
| (opsional) | Super Admin | Log Aktivitas | Jejak login, perubahan data, dan ekspor di semua OPD |

## Hal yang perlu dikonfirmasi ke pengguna

- Daftar OPD dan bidang yang sebenarnya akan dimasukkan (data demo hanya contoh).
- Siapa yang memegang akun Super Admin, dan siapa Admin OPD di tiap perangkat daerah.
- Aturan kata sandi: saat ini hanya Super Admin yang mengganti kata sandinya sendiri; kata sandi akun lain diatur lewat Data Pegawai.
- Ambang kategori Rendah/Sedang/Tinggi (sementara 60% dan 80% dari skala maksimum) dan rumus rekomendasi.

## Istilah penting

- Belum ada laporan tidak sama dengan nilai nol atau perilaku buruk.
- "Pendapat penilai" (Ya/Tidak) adalah opini penilai, bukan keputusan promosi.
- Data identitas di laporan adalah salinan saat penilaian, jadi perubahan data pegawai setelahnya tidak mengubah hasil lama.
