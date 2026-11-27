# Prompt penyempurnaan UI/UX SIKAP

Gunakan prompt ini untuk audit dan implementasi UI/UX pada proyek SIKAP yang sudah berjalan. Targetnya adalah aplikasi administrasi yang rapi, mudah digunakan, dan mudah dijelaskan saat bimbingan skripsi. Dosen pembimbing adalah pengamat alur dan hasil; pengguna operasional tetap BKPSDM, admin OPD, dan pegawai.

## Tugas

Evaluasi UI/UX berdasarkan kode dan tampilan aktual, susun prioritas, lalu langsung implementasikan perbaikan yang relevan. Pertahankan tujuan, perilaku, data, dan hak akses sistem. Selesaikan setiap perubahan sampai dapat diperiksa, termasuk kondisi gagal dan responsifnya.

Ukuran keberhasilan utama: pengguna mengetahui sedang berada di halaman apa, konteks data yang dilihat, tindakan yang tersedia, hasil tindakannya, serta arti dan batas hasil penilaian. Tampilan harus mendukung pembacaan data dan penyelesaian tugas.

## Baca konteks sebelum bekerja

1. Baca AGENTS.md jika ada, PRD.md, DESIGN.md, README.md, docs/UI-SIKAP.md, docs/UI-MONITORING.md, docs/UI-VISUALIZATIONS.md, dan docs/UI-REPORTS.md.
2. Baca docs/INTERPRETASI-HASIL.md, docs/PROMPT-EVALUASI-FITUR.md, dan docs/EVALUASI-FITUR-2026-11-19.md untuk batas perhitungan, bug yang sudah diperbaiki, serta verifikasi yang masih tertunda.
3. Periksa git diff, route, middleware, layout bersama, komponen, CSS, JavaScript, controller/service yang memasok data, serta tes terkait. Pertahankan perubahan pengguna yang sudah ada.
4. Gunakan screenshot Figma dari percakapan dan sumber lokal docs/figma jika tersedia sebagai referensi. Jika sumber tidak dapat diakses, sebutkan keterbatasannya; jangan mengklaim telah memeriksa file Figma.

## Gunakan skill secara terarah

Maksimalkan hasil dari skill yang tersedia. Baca SKILL.md sebelum menerapkannya. Jangan mengaku menggunakan skill hanya karena namanya disebut di laporan. Jika ada salinan skill dengan fungsi sama, pilih satu. Gunakan arahan pengguna dan konvensi proyek untuk menyelesaikan rekomendasi yang bertentangan.

| Tahap | Skill | Hasil yang harus terlihat |
|---|---|---|
| Memahami pekerjaan | using-agent-skills, brainstorming | Peta pengguna dan tugas; gunakan keputusan yang sudah disepakati, tanyakan hanya kekosongan yang benar-benar menghambat |
| Membatasi lingkup | planning-and-task-breakdown atau writing-plans | Daftar perubahan berurutan dengan halaman, alasan, risiko, dan cara memeriksa |
| Arah visual | ui-ux-pro-max | Pencarian lokal terarah tentang tabel, form, navigasi, chart, dan aksesibilitas; keputusan sesuai SIKAP |
| Konsistensi | design-system, frontend-ui-engineering | Pakai token, komponen, Bootstrap, Blade, dan Bootstrap Icons yang sudah ada; hindari stylesheet saling menimpa |
| Pemeriksaan visual | impeccable atau interface-kit | Hierarki, kepadatan, jarak, kontras, dan konsistensi komponen dengan temuan konkret |
| Menghindari desain generik | antislop, antislop-ui, antislop-layoutmobile | Mode during sesuai pilihan sesi; layout operasional, responsif, dekorasi terbatas |
| Bahasa dan interaksi | antislop-copywriting, antislop-human | Bahasa Indonesia konsisten, status jelas, label bermakna, keyboard dan fokus yang benar |
| Aksesibilitas | accessibility-engineering | Audit terarah dengan bukti dan perbaikan; jangan menyatakan patuh WCAG hanya dari inspeksi kode |
| Menemukan masalah | systematic-debugging | Reproduksi dan akar penyebab masalah interaksi sebelum memperbaiki |
| Implementasi | ponytail, incremental-implementation, antislop-code | Perubahan terkecil yang lengkap, memakai ulang pola lokal, komentar hanya saat diperlukan |
| Regresi perilaku | test-driven-development | Tes gagal untuk bug logika/interaksi yang terbukti; hindari tes yang sekadar menyalin CSS |
| Memeriksa hasil | browser-testing-with-devtools, verification-before-completion | Bukti browser dan tes yang benar-benar dijalankan; catat yang tidak bisa diperiksa |
| Penyelesaian | last-20-percent, code-review-and-quality, documentation-and-adrs | Cek keadaan kosong/gagal, nama panjang, detail konsistensi, dan catat hasil serta batas pemeriksaan |

Skill tambahan digunakan bila ada kebutuhan nyata: figma-design-to-code untuk mengambil konteks Figma melalui tool terkait; performance-optimization setelah ada hasil pengukuran; security-and-hardening ketika perubahan menyentuh batas akses; dispatching-parallel-agents untuk audit independen jika tool tersedia. Baca prasyarat masing-masing sebelum memakainya.

Skill presentasi, spreadsheet, image generation, deployment, dan integrasi layanan tidak perlu dijalankan hanya untuk memenuhi jumlah skill. Jangan memasang paket atau mengganti framework karena rekomendasi generik skill. Laporkan skill yang benar-benar dipakai dan kontribusinya secara singkat.

## Batas yang wajib dipertahankan

- Stack Laravel/Blade, Bootstrap, JavaScript dan Chart.js yang sudah digunakan. Pertahankan identitas SIKAP, logo yang diunggah, foto relevan, serta arah DESIGN.md.
- BKPSDM mengelola master data, instrumen, dan periode. Admin OPD memantau OPD sendiri. Pegawai menilai sesuai penugasan dan hak akses. Menyembunyikan tombol tidak menggantikan otorisasi server.
- Instrumen published/retired terkunci; perubahan dilakukan melalui draft/versi baru. Snapshot tugas dan laporan historis tidak ditulis ulang.
- Skala dan aspek dinamis, termasuk nol/negatif. Jangan hardcode 1-10, sepuluh aspek, atau batas kategori sementara di komponen baru.
- Rumus/kategori menunggu persetujuan instansi. Hindari klaim dasar teori, validitas, akurasi, atau kelayakan promosi yang belum dibuktikan. Opini rekomendasi penilai bukan keputusan jabatan otomatis.
- Pertahankan filter, dropdown, jumlah baris, pagination, detail penilai yang dapat dibuka, impor Excel, ekspor, dan fitur profil.
- Rekap & Laporan tetap satu halaman tanpa tab/switch: laporan individual dan jawabannya tersedia di rincian pegawai. Jangan membuat halaman duplikat atau mengembalikan blok agregat Kesimpulan Hasil yang sudah diminta dihapus.
- Riwayat penilaian tetap nonaktif. NIP profil tetap read-only, bio singkat tidak dikembalikan, logo tidak dibuat dapat dikustomisasi pengguna.
- Jangan mengubah data aktif atau akun untuk demo. Gunakan data sintetis terisolasi; jangan memuat NIP, email, password, atau foto pribadi ke screenshot publik.
- Jangan commit, push, deploy, atau menambahkan modul baru di luar perbaikan UI/UX tanpa instruksi yang sesuai.

## Peta evaluasi halaman

| Halaman | Pertanyaan pengguna yang perlu terjawab | Fokus perbaikan |
|---|---|---|
| Landing dan login | Ini sistem apa dan bagaimana masuk? | Identitas jelas, paragraf singkat, tombol login/masuk, gambar proporsional, pesan login gagal yang dapat ditindaklanjuti |
| Sidebar dan layout | Saya berada di mana dan bisa ke mana? | Menu aktif, judul konsisten, identitas peran, navigasi keyboard, offcanvas mobile tanpa menutupi fokus |
| Dashboard BKPSDM/admin OPD | OPD/periode mana yang dipantau dan apa yang perlu diperiksa? | Konteks, angka yang bersumber dari data, hierarki monitoring dan akses cepat, tanpa KPI atau kesimpulan berulang |
| Perangkat daerah | OPD mana yang dipilih dan subunit apa yang dimiliki? | Master-detail, penanda pilihan, status aktif/nonaktif, tindakan sesuai hak akses |
| Manajemen pegawai | Siapa pegawainya dan bagaimana mencari/mengelolanya? | Identitas terbaca, filter OPD/bidang/jenjang/status, pagination, impor dengan pratinjau serta error per baris |
| Instrumen | Versi mana, skala apa, dan apa yang boleh diedit? | Status versi, label skala, batas kategori, pertanyaan dinamis, pesan validasi dekat sumber kesalahan |
| Periode | Kapan berlangsung dan apa statusnya? | Tanggal WIB, OPD/instrumen, peserta, progres dengan pembilang/penyebut, tindakan lifecycle yang sesuai |
| Tugas dan form penilaian | Siapa yang dinilai dan apakah jawaban terkirim? | Identitas target, periode, makna nilai, jawaban awal kosong, input lama pulih setelah gagal, status submit |
| Monitoring | Siapa sudah menilai dan siapa masih tertunda? | Kelompok per penilai, detail target, progres tugas, filter dan pagination yang mempertahankan konteks |
| Visualisasi | Bagaimana profil nilai dan pembandingnya? | Spider chart, benchmark dalam periode/versi yang sama, jumlah laporan, konteks pegawai, tabel ekuivalen, bubble yang tidak menduplikasi informasi |
| Rekap & Laporan | Bagaimana hasil ringkas dan bukti individualnya? | Satu rekap per pegawai, laporan penilai di rincian pegawai, jawaban per aspek dapat dibuka, ekspor sesuai konteks |
| Profil | Data mana dapat saya ubah? | Label jelas, NIP read-only, foto/email/telepon/password, validasi dan konfirmasi perubahan |

## Aturan visual dan bahasa

- Pertahankan gaya administrasi yang tenang: warna primer untuk tindakan utama/pilihan, warna status hanya jika ada arti yang jelas. Hindari ornamen, efek berlebihan, dan menumpuk panel di dalam panel.
- Gunakan hierarki judul, konten, dan metadata yang konsisten. Ukuran kecil pada screenshot tidak harus ditiru jika sulit dibaca. Teks tabel utama sekitar 14px dan input mobile 16px merupakan titik awal, lalu verifikasi pada viewport nyata.
- Gunakan spacing dan radius dari pola proyek; kartu entitas maksimal 8px. Bagian halaman berupa layout/band, bukan seluruhnya kartu mengambang.
- Kontrol ikon memakai library yang sudah ada, accessible name, dan tooltip bila tidak familier. Aksi utama memiliki label kerja yang jelas. Hindari tombol ikon ambigu untuk operasi penting.
- Gunakan istilah Indonesia konsisten: Perangkat Daerah, Bidang, Pegawai yang Dinilai, Penilai, Periode, Draf, Terbit, Ditutup, Diarsipkan. Petakan label UI ke status backend tanpa mengubah nilai tersimpan.
- Bedakan jumlah pegawai, jumlah penilai unik, jumlah tugas, dan jumlah laporan. Jangan menggunakan label jumlah penilai untuk metrik yang sebenarnya menghitung laporan.
- Jangan memenuhi halaman dengan penjelasan fitur, gaya desain, atau tutorial. Gunakan label, struktur, status singkat, dan keterangan data seperlunya. Penjelasan panjang untuk dosen ditempatkan di dokumen demo.
- Format angka/tanggal konsisten; tampilkan WIB jika relevan. Persentase dibulatkan untuk dibaca tanpa mengubah perhitungan sumber. Null ditampilkan sebagai belum tersedia, bukan nol.

## Interaksi dan kondisi data

Periksa kondisi normal, kosong sejak awal, hasil filter kosong, data belum lengkap, loading, berhasil, gagal validasi, sesi kedaluwarsa, dan akses ditolak sesuai fitur yang disentuh. Jangan membuat semua kondisi itu menjadi notifikasi berulang.

- Filter: label terlihat, konteks aktif jelas, reset mempertahankan scope akses, dependensi OPD/periode/bidang/pegawai konsisten.
- Form: label terhubung input, error dekat kolom, input aman dipertahankan setelah gagal, tombol simpan memberi status, validasi server tetap berjalan. Jangan mengisi kembali password dalam HTML.
- Submit: gunakan guard yang sudah ada bila cocok. Jangan menonaktifkan field yang harus ikut terkirim atau membebaskan submit melalui timeout tanpa tahu hasil request.
- Detail/modal: dapat dibuka dengan keyboard, aria-expanded mengikuti keadaan, Escape dan pemulihan fokus bekerja sesuai komponen.
- Chart: label dan legenda terbaca, ukuran stabil, batas skala sesuai versi; tidak membuat poligon palsu saat data tidak cukup. Tabel nilai tetap tersedia sebagai alternatif.
- Insight: bersumber dari data valid, tidak mengklaim kausalitas, menampilkan kondisi seri/tidak cukup data secara jujur. Tidak menganggap selisih kecil sebagai masalah pegawai tanpa acuan.
- Rekomendasi jabatan: urutan terendah di kiri dan tertinggi di kanan sesuai instrumen, tanpa mengubah makna nilai atau opsi tersimpan.

## Responsif dan aksesibilitas

Uji paling sedikit lebar 360, 390, 768, 1024, dan 1440px; sertakan laptop 1366x768 untuk presentasi. Periksa zoom 200%, nama pegawai/OPD panjang, banyak aspek, dan data kosong.

- Tidak ada overflow horizontal seluruh halaman. Tabel lebar boleh scroll di region bernama; identitas baris tetap dapat diketahui dan elemen sticky tidak menutupi fokus.
- Filter menumpuk dengan urutan logis di mobile. Sidebar tidak memblokir konten setelah ditutup. Jangan menyembunyikan tindakan penting hanya pada layar kecil.
- Target interaksi utama diusahakan minimal 44x44 CSS px. Audit persyaratan aksesibilitas berdasarkan standar yang relevan, bukan menganggap angka desain itu sertifikasi.
- Kontras teks normal minimal 4.5:1 dan teks besar 3:1. Status tidak bergantung pada warna saja. Ukur warna sebenarnya, termasuk teks muted dan badge.
- Heading, label, nama tombol, scope tabel, status region, skip link, dan fokus terlihat benar. Gunakan HTML native sebelum ARIA tambahan.
- Keyboard dapat menyelesaikan alur; tidak ada perangkap fokus. Hormati reduced motion. Pastikan zoom dan password manager tetap dapat digunakan.

## Urutan pengerjaan dan bukti

1. Inventarisasi halaman dan screenshot baseline jika browser tersedia. Catat temuan dengan format: halaman, peran, tindakan, masalah teramati, dampak, bukti, perbaikan, dan cara verifikasi.
2. Pisahkan bug terkonfirmasi, masalah kegunaan yang teramati, dan preferensi visual. Prioritaskan P1 yang menghambat tugas/membuat data salah dipahami, P2 konsistensi/responsif/aksesibilitas, lalu P3 pemolesan.
3. Terapkan perbaikan komponen bersama yang terbukti perlu, lalu halaman terdampak. Jangan melakukan redesign total atau mengganti struktur hanya karena tren.
4. Implementasikan per batch yang lengkap. Untuk perubahan logika, buat regresi yang relevan dan periksa alur normal/gagal serta batas akses. Untuk perubahan visual, lakukan pemeriksaan browser sebelum/sesudah.
5. Jalankan tes sesuai cakupan, build, dan diff check. Jika layout bersama berubah, periksa seluruh peran dan halaman utama yang menggunakannya.
6. Catat hasil di docs/EVALUASI-UI-UX.md: temuan, perubahan, skill yang benar-benar digunakan, bukti verifikasi, dan pekerjaan tersisa. Jika browser/tool gagal, lanjutkan pemeriksaan yang tersedia dan nyatakan pemeriksaan visual belum dilakukan; jangan melewati pembatasan tool.

## Skenario agar mudah ditinjau dosen pembimbing

Buat docs/PANDUAN-DEMO-DOSEN.md dengan skenario 5-7 menit menggunakan data sintetis. Ini dokumen pendamping, bukan menu baru di aplikasi.

1. Kenalkan tujuan sistem dan tiga kelompok akses melalui landing/login.
2. Sebagai BKPSDM, tunjukkan hubungan OPD, bidang, pegawai, versi instrumen dan periode.
3. Sebagai pegawai, buka satu tugas, isi penilaian sesuai skala, lalu tunjukkan hasil pengiriman.
4. Sebagai admin yang berhak, lihat progres penilai pada Monitoring dan buka daftar targetnya.
5. Pilih pegawai/periode pada Visualisasi, baca spider chart bersama tabel, jelaskan sumber pembanding dan jumlah laporan valid.
6. Buka Rekap & Laporan, beralih ringkasan ke bukti individual dan ekspor bila tersedia.
7. Jelaskan keterbatasan rumus sementara dan bahwa rekomendasi bukan keputusan promosi otomatis.

Sertakan pertanyaan pemeriksaan pemahaman: Siapa menilai siapa? Dari periode/versi mana angka berasal? Apa bedanya belum dinilai dengan nilai rendah? Bagaimana ringkasan ditelusuri ke laporan? Apa yang hanya boleh dikelola BKPSDM?

Catat jawaban, salah tafsir, kebutuhan bantuan, dan waktu tugas hanya setelah pengamatan nyata. Jangan mengarang skor SUS/UAT, tingkat keberhasilan, atau pernyataan bahwa dosen sudah memahami aplikasi. Bila perubahan menunjukkan perbaikan teknis tetapi belum diuji pengguna, nyatakan demikian.

## Syarat selesai dan laporan akhir

- Setiap temuan yang dikerjakan memiliki perubahan dan hasil pemeriksaan; temuan tertunda tetap tercatat beserta alasannya.
- Navigasi, filter, paging, detail, skala, status, dan alur penyimpanan yang sudah ada tetap bekerja sesuai hak akses.
- Tidak ada metrik/penjelasan yang menyesatkan, halaman duplikat, atau bagian Kesimpulan Hasil agregat yang dikembalikan.
- Visual, keyboard, dan responsif hanya dinyatakan lolos jika diperiksa. Tes otomatis tidak menggantikan verifikasi browser atau evaluasi pengguna.
- Laporkan ringkas perubahan paling berdampak, alasan, file/dokumen, hasil pengujian, URL lokal jika tersedia, dan bagian yang belum bisa dicek. Jangan menyatakan seluruh sistem sempurna atau siap produksi tanpa bukti.
