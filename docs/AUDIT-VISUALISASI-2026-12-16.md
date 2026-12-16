# Audit Halaman Visualisasi Penilaian

Tanggal: 2026-12-16. Metode: skill `dataviz` (pemilihan bentuk grafik, daftar anti-pattern, validator palet). Halaman dirender dengan data `ThesisDemoSeeder` di database SQLite terpisah, lalu diambil tangkapan layarnya di desktop (1440 px) dan ponsel (390 px) untuk dua kondisi: "Seluruh Pegawai" dan satu pegawai terpilih.

## Ringkasan

Halaman ini **jujur secara data**: nilai kosong tidak dianggap nol, ada tabel pendamping, rumusnya dijelaskan, dan opini penilai tidak disajikan sebagai keputusan. Namun **dua dari tiga grafik belum menjawab pertanyaan stakeholder dengan cepat**, dan satu grafik menampilkan informasi ganda. Yang sudah tepat sasaran adalah KPI, tabel aspek, dan daftar "Laporan Rendah Terbanyak".

Pertanyaan yang biasanya dibawa pimpinan atau admin ke halaman ini:

1. Secara umum, bagaimana perilaku pegawai di periode ini?
2. Aspek mana yang paling perlu dibahas?
3. Siapa yang perlu perhatian?
4. Untuk satu pegawai: di aspek mana dia di atas atau di bawah rata-rata?

| Elemen | Pertanyaan | Tepat sasaran? | Tepat fungsi? |
|---|---|---|---|
| KPI ringkasan (skor, laporan, % naik jabatan) | 1 | Ya | Ya |
| Spider chart | 2, 4 | Lemah | Lemah: selisih kecil tak terlihat |
| Insight utama | 2 | Sebagian | Menyesatkan bila selisih sangat kecil |
| Tabel rincian aspek | 2, 4 | Ya | Ya, tetapi ada kolom ganda |
| Bubble per pertanyaan | 2 | Sebagian | Lemah: luas bubble sulit dibandingkan |
| Bubble sebaran pegawai | 3 | Lemah | Lemah: sumbu X tidak bermakna |
| Laporan Rendah Terbanyak | 3 | Ya | Ya |

## Temuan

### V1. Pesan error PHP tampil di atas halaman (prioritas tertinggi)

Dua baris `Deprecated: Constant PDO::MYSQL_ATTR_SSL_CA ...` tercetak di bagian atas setiap halaman, baik di desktop maupun ponsel. Pesan ini berasal dari konfigurasi bawaan Laravel yang dijalankan di PHP 8.5. Selain merusak tampilan, pesan ini akan ikut masuk ke screenshot BAB 4. Ini bukan masalah grafik, tetapi paling mendesak diperbaiki sebelum mengambil screenshot.

### V2. Spider chart tidak cocok untuk membandingkan 10 aspek yang nilainya berdekatan

- **Bentuk grafik:** tugasnya membandingkan besaran per aspek terhadap pembanding. Menurut acuan skill, bentuk yang tepat adalah batang atau titik pada satu sumbu lurus. Radar memaksa mata membandingkan panjang di sudut yang berbeda-beda.
- **Selisih tidak terlihat:** sumbu radial memakai rentang 0–10, sementara data berkumpul di 6,5–7,8. Contohnya Tanggung Jawab milik Bambang Hartono (6,50 vs rata-rata 7,28). Selisih itu yang paling relevan untuk dibahas, tetapi di grafik hanya tampak beberapa piksel.
- **Garis ganda di mode "Seluruh Pegawai":** profil dan pembanding berasal dari data yang sama, sehingga garis putus-putus tertutup garis biru. Di tabel, kolom "Skor Profil" dan "Rata-rata Periode" juga identik.
- **Ponsel:** radar mengecil menjadi sekitar 120 px, dan label aspek saling bertumpuk.
- **Warna:** validator gagal di cek *chroma floor* untuk abu-abu pembanding (`#596579`). Ini sebenarnya wajar, karena abu-abu memang dipakai sebagai konteks. Pola "biru untuk yang dipilih, abu-abu untuk pembanding" justru sudah sesuai pola *emphasis* di skill. Masalahnya ada di bentuk grafik, bukan warna.

**Rekomendasi:** ganti radar dengan **dot plot horizontal (diagram titik)**, satu baris per aspek dan diurutkan dari selisih terbesar. Tampilkan titik biru untuk profil dan penanda abu-abu untuk rata-rata periode, dihubungkan garis tipis (bentuk *dumbbell*). Sumbu dipotong ke rentang data dengan label skala yang jelas, dan selisih (+0,4 / −0,8) ditulis di ujung baris. Untuk mode "Seluruh Pegawai", tampilkan satu deret saja dan sembunyikan kolom pembanding yang identik.

Spider chart memang populer di dokumen HR. Kalau dosen atau instansi secara khusus memintanya, radar bisa dipertahankan sebagai tampilan sekunder. Tetap saja, dot plot lebih mudah dibaca dan lebih mudah dipertanggungjawabkan.

### V3. Insight "tertinggi/prioritas" tidak menyebut besarnya selisih

Pada data demo, "Skor relatif tertinggi: Inisiatif (7,43)" dan "Prioritas: Adaptasi (7,00)" hanya berselisih 0,43 di skala 1–10, dan keduanya berkategori Menengah. Tanpa angka, stakeholder bisa menganggap selisih ini bermakna.

**Rekomendasi:** tampilkan nilai dan selisihnya terhadap rata-rata periode, misalnya "Adaptasi 7,00 (−0,43 dari rata-rata)". Bila selisih tertinggi dan terendah di bawah ambang tertentu (misalnya 0,5), tampilkan "Perbedaan antaraspek kecil". Logika serupa sudah ada untuk kondisi "seimbang", tinggal diperluas.

### V4. Kolom "Kategori" tidak membedakan apa pun

Di data demo, semua aspek berkategori "Menengah". Kolom ini tetap berguna sebagai label teks pendamping warna, tetapi tidak membantu mengurutkan. Ini sejalan dengan V2: urutkan tabel berdasarkan selisih terhadap rata-rata, atau tambahkan kolom selisih.

### V5. Bubble "Sebaran Jawaban per Pertanyaan": bentuknya kurang tepat untuk skala berurutan

- **Bentuk grafik:** datanya adalah sebaran jawaban pada skala berurutan (1–10). Menurut acuan skill, data seperti ini paling tepat disajikan sebagai **diverging stacked bar** (batang bertumpuk dengan titik tengah netral) atau batang bertumpuk 100%. Luas lingkaran sulit dibandingkan secara akurat.
- **Ruang kosong:** sumbu X 0,5–10,5 menyisakan area kosong di skor 1–4.
- **Ponsel:** bubble saling menumpuk sehingga tidak terbaca.
- **Warna:** palet merah/kuning/hijau lulus validator untuk buta warna (ΔE terburuk 15,3). Peringatannya hanya pada kontras kuning (`#d7a21c`, 2,31:1 terhadap putih). Keterangan teks dan tabel distribusi sudah menjadi penolong, sehingga syarat skill terpenuhi.

**Rekomendasi:** ganti dengan **batang bertumpuk 100% per pertanyaan**, dengan tiga segmen Rendah/Menengah/Tinggi dan persentase di segmen yang cukup lebar. Urutkan dari porsi "Rendah" terbesar. Grafik ini langsung menjawab "pertanyaan mana yang paling banyak dinilai rendah", dan tetap terbaca di ponsel. Rincian per skor 1–10 cukup tetap di tabel distribusi yang sudah ada.

### V6. Bubble "Sebaran Penilaian Pegawai": sumbu X tidak bermakna bagi stakeholder

- **Tiga kode visual sekaligus:** sumbu X = jumlah penilai, sumbu Y = rata-rata, ukuran = jumlah laporan rendah. Jumlah penilai adalah variabel administratif, bukan ukuran kinerja, jadi posisi kiri-kanan tidak bermakna bagi pembaca.
- **Nama tidak terlihat:** titik-titik saling menumpuk dan namanya hanya muncul lewat hover. Skill menyebut tooltip tidak boleh menjadi satu-satunya cara membaca nilai.
- **Pegawai terpilih:** grafik hanya berisi satu titik, sehingga tidak informatif.
- **Label sumbu janggal:** sumbu Y menampilkan 0,6 dan 10,5 sebagai tick.
- **Yang sudah tepat:** daftar "Laporan Rendah Terbanyak" di sebelahnya sudah menjawab pertanyaan "siapa yang perlu perhatian" dengan lebih jelas.

**Rekomendasi:** ganti dengan **daftar batang horizontal per pegawai**, diurutkan dari rata-rata terendah. Setiap baris berisi nama, batang rata-rata, garis rata-rata periode, dan jumlah laporan rendah sebagai angka. Untuk 25 pegawai, tampilkan 10 terbawah dengan opsi "tampilkan semua". Sembunyikan bagian ini saat satu pegawai dipilih.

### V7. Yang sudah baik dan perlu dipertahankan

- **KPI ringkasan:** cara yang tepat untuk "satu angka utama", sesuai acuan skill (stat tile, bukan grafik).
- **Nilai kosong tidak dianggap nol**, dan ada empty state.
- **Tabel pendamping** tersedia untuk setiap grafik (aksesibilitas).
- **Filter** berada di satu baris di atas semua grafik.
- **Teks peringatan** "Prioritas relatif, bukan keputusan kepegawaian otomatis" dan "Rumus menunggu pengesahan instansi" sejalan dengan BAB 1 draft.
- **Warna pembanding** abu-abu dengan profil berwarna sudah sesuai pola emphasis.

## Urutan perbaikan yang disarankan

1. **V1:** hilangkan pesan deprecation (wajib sebelum screenshot).
2. **V2 + V3 + V4:** ganti radar dengan dot plot/dumbbell, tambahkan selisih di insight dan tabel. Dampaknya paling besar untuk stakeholder.
3. **V6:** ganti bubble pegawai dengan daftar batang terurut.
4. **V5:** ganti bubble per pertanyaan dengan batang bertumpuk 100%.

## Catatan untuk draft skripsi

- **Kebutuhan awal instansi:** draft menyebut "visualisasi hasil belum tersedia". Audit ini bisa menjadi bahan **BAB 4.5.3 (iterasi)**: visualisasi awal (radar, bubble) dievaluasi, lalu diperbaiki berdasarkan prinsip pemilihan bentuk grafik.
- **Rujukan pustaka:** bila ingin dicantumkan, prinsipnya (bandingkan besaran dengan posisi pada sumbu bersama, bukan sudut atau luas) berasal dari literatur persepsi visual klasik, misalnya Cleveland & McGill (1984). Cari dan verifikasi sumbernya sendiri sebelum dikutip.
- **Black Box:** skenario BB-18 di draft (membandingkan visualisasi dengan data acuan) tetap berlaku untuk bentuk grafik baru.
