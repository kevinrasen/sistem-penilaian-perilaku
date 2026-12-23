# Panduan demo SIKAP untuk dosen pembimbing

Durasi sasaran 5–7 menit. Demo memakai data sintetis `ThesisDemoSeeder` (Diskominfostandi, 26 akun), tidak pernah data pegawai nyata. Dokumen ini adalah skenario, bukan catatan uji pengguna.

## Persiapan

- **Tempat demo:** situs Railway (alamatnya dibagikan terpisah, tidak ditulis di repo), atau lokal dengan `npm run dev:demo` di http://127.0.0.1:8001.
- **Akun:** `admin@sikap.test` (Admin OPD), `kadis@sikap.test` (Pimpinan), `kabid1@sikap.test` (Kabid), `staff1.2@sikap.test` (Staf). Password demo awal `password`; di Railway, pakai password yang sudah diganti.
- Periode "Semester Berjalan" sedang dibuka, dan setiap penilai masih punya tugas yang belum dikirim.
- Penilaian yang sudah dikirim tidak bisa diubah. Sebelum hari demo, kosongkan data latihan: lokal dengan `npm run demo:reset`; di Railway, minta pengisian ulang database demo.
- Gunakan jendela browser terpisah (atau Incognito) untuk tiap peran. Login dibatasi 10 percobaan per menit, jadi jangan berganti akun terlalu cepat.

## Alur presentasi

| Waktu | Akun | Tindakan | Hal yang dijelaskan |
|---|---|---|---|
| 0:00–0:40 | — | Landing → Masuk dengan akun pegawai | SIKAP menilai perilaku kerja antarpegawai; akses mengikuti peran |
| 0:40–1:40 | Admin | Bidang, Data Pegawai, Instrumen Penilaian, Periode Penilaian | Admin OPD mengelola data unitnya; periode memakai satu versi instrumen dan membuat tugas penilaian |
| 1:40–2:50 | Staf | Penilaian Perilaku → pilih target → isi semua butir → kirim → Riwayat Penilaian | Target ditentukan aturan jenjang dan bidang; kiriman harus lengkap dan tidak bisa diubah |
| 2:50–3:30 | Admin | Monitoring Penilaian | Progres = tugas selesai dibanding total; dari sini Admin bisa langsung membuka hasil periode di Laporan Penilaian |
| 3:30–4:40 | Admin | Visualisasi: seluruh pegawai, lalu pilih satu pegawai | Pita sebaran jawaban dan peringkat untuk seluruh pegawai; radar hanya untuk satu pegawai |
| 4:40–5:40 | Admin | Laporan Penilaian → rincian pegawai → Unduh Excel | Rekap merangkum laporan valid; ekspor sama dengan tampilan |
| 5:40–6:30 | Pimpinan | Dashboard dan Rekap | Pimpinan membaca laporan tanpa identitas penilai; kategori dan pendapat penilai bukan keputusan |
| (opsional) | Admin | Log Aktivitas | Jejak audit login, perubahan data, dan ekspor; tidak bisa diubah |

## Istilah penting

- Belum ada laporan tidak sama dengan nilai nol atau perilaku buruk.
- Kategori Rendah/Sedang/Tinggi memakai ambang sementara (60% dan 80% dari skala maksimum), bukan ketentuan instansi.
- "Pendapat penilai" (Ya/Tidak) adalah opini penilai, bukan keputusan promosi.
- Data identitas di laporan adalah salinan saat penilaian, jadi perubahan data pegawai setelahnya tidak mengubah hasil lama.

## Catatan pengamatan setelah demo

| Pertanyaan kepada pengamat | Jawaban/pemahaman aktual | Kesulitan atau bantuan | Tindak lanjut |
|---|---|---|---|
| Siapa menilai siapa dalam periode ini? | Belum diamati | | |
| Apa yang dikelola Admin OPD dan apa yang hanya dibaca Pimpinan? | Belum diamati | | |
| Dari mana skor dan kategori pada grafik berasal? | Belum diamati | | |
| Apa beda belum dinilai dan nilai rendah? | Belum diamati | | |
| Bagaimana menelusuri rekap ke laporan individual? | Belum diamati | | |

Isi berdasarkan pengamatan nyata. Catat waktu tugas bila diukur, tanpa mengubahnya menjadi skor SUS/UAT tanpa instrumen dan prosedur pengujian yang sesuai.
