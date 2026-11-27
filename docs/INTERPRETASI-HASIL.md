# Interpretasi Hasil Penilaian

Status: prototipe aturan, belum disahkan BKPSDM. Diperbarui 12 November 2026.

Revisi UI 19 November 2026: blok agregat Kesimpulan Hasil tidak lagi ditampilkan pada dashboard dan rekap atas permintaan pemilik. Aturan interpretasi tetap digunakan pada rincian pegawai dan visualisasi; perhitungan tidak berubah. Rekap dan laporan individual kini berada pada satu halaman Rekap & Laporan, dengan dua tab dan filter bersama. URL lama /admin/reports mengarah ke tab laporan setelah pemeriksaan hak akses.

## Dasar dan Batasan

- OPM, Developing Performance Standards: standar kinerja perlu objektif, terukur, realistis, dan dinyatakan jelas. Ini referensi metodologis, bukan regulasi ASN Indonesia.
  https://www.opm.gov/policy-data-oversight/performance-management/reference-materials/articles/developing-performance-standards/
- OECD/European Union/EC-JRC (2008), Handbook on Constructing Composite Indicators: Methodology and User Guide, DOI 10.1787/9789264043466-en. Agregasi membutuhkan landasan konseptual, pilihan bobot yang jelas, serta pemeriksaan ketahanan hasil.
  https://www.oecd.org/en/publications/handbook-on-constructing-composite-indicators-methodology-and-user-guide_9789264043466-en.html

Tidak ada ambang universal 20-40%, 40-70%, atau 70-100% yang ditetapkan kedua sumber untuk penilaian perilaku ini. Interval tersebut tidak boleh diklaim sebagai standar ilmiah atau aturan BKPSDM. UAT menilai penerimaan sistem, bukan otomatis menjadi rubrik perilaku pegawai. Skala Likert saja juga tidak menetapkan batas kelayakan jabatan.

## Implementasi Sementara

1. Laporan valid harus memuat seluruh pertanyaan versi instrumen dengan skor dalam rentangnya. Laporan tidak valid dikecualikan dan jumlahnya ditampilkan.
2. Rata-rata dihitung dari seluruh pertanyaan dan penilai valid dengan bobot sama, dalam skala asli. Ini asumsi operasional sementara, bukan pembuktian bahwa jarak tiap pilihan ordinal setara.
3. Kategori menggunakan batas versi instrumen: rendah di bawah low_boundary; sedang dari low_boundary sampai sebelum high_boundary; tinggi mulai high_boundary. Kategori ditentukan sebelum pembulatan.
4. Contoh versi awal: skala 1-10, rendah <6, sedang 6 sampai <8, tinggi >=8. Bukan persentase. Versi lain dapat memiliki batas berbeda.
5. Filter batas laporan rendah pada grafik tidak mengubah kategori kesimpulan; batas kategori tetap milik versi instrumen.
6. Tidak ada laporan valid berarti belum tersedia, bukan nilai nol/rendah. Hasil tetap sementara ketika periode terbuka, tugas belum lengkap, terdapat laporan yang dikecualikan, atau kelengkapan arsip tidak diketahui.
7. Aspek tertinggi dan terendah bersifat relatif; seluruh aspek yang seri ditampilkan. Rata-rata yang sama pada semua aspek tidak diberi klaim keunggulan relatif.
8. Tindak lanjut adalah saran diskusi/pengembangan berbasis aturan yang dapat ditelusuri, bukan prediksi AI atau keputusan otomatis promosi. Pendapat kenaikan jabatan dari penilai tetap terpisah.

## Validasi dengan Instansi

- Tentukan definisi perilaku per pertanyaan dan contoh perilaku teramati untuk setiap tingkat skor.
- Minta ahli/pejabat berwenang menilai validitas isi serta menyetujui batas kategori dan bobot.
- Uji coba instrumen: konsistensi penilai, bias, reliabilitas yang sesuai konstruk, sensitivitas ambang/bobot, dan kecukupan jumlah serta komposisi penilai.
- Tetapkan mekanisme klarifikasi hasil, kewenangan tindak lanjut, dan perlindungan identitas penilai.
- Setelah disahkan, terbitkan versi instrumen baru; jangan menulis ulang aturan laporan lama.

## Revisi Periode

Draft: nama, tanggal, OPD, instrumen, dan peserta dapat diubah dengan validasi yang sudah ada.
Terbuka/ditutup: hanya nama dan tanggal. Jadwal wajib mencakup seluruh tanggal pengiriman laporan dalam WIB. Periode terbuka tidak dapat diberi tanggal selesai sebelum hari ini. Perubahan jadwal tidak membuka kembali periode ditutup.
Arsip/legacy: hanya baca. OPD, versi, peserta, tugas, serta laporan periode yang sudah dibuka tidak diubah oleh revisi jadwal.
