# D1. Revisi UC-05: dari "Kelola Relasi Jenjang" menjadi "Kelola Bidang dan Jenjang Jabatan"

Status: draf teks pengganti, siap disalin ke laporan.
Bagian yang terdampak: diagram use case (Gbr 4.x), Tabel 4.2 (hak Admin), Tabel 4.7, Gbr 4.8, Gbr 4.20, dan beberapa kalimat lain (lihat bagian 6).

## 1. Apa yang berubah dan mengapa

Draf saat ini menggambarkan Admin **memasukkan pasangan penilai–target satu per satu** lalu sistem memvalidasinya. Sistem yang dibangun tidak bekerja seperti itu:

| Draf lama | Sistem yang dibangun |
|---|---|
| Admin memasukkan relasi penilai–target secara manual. | Admin hanya mengelola **bidang** dan menetapkan **jabatan + bidang** setiap pegawai. |
| Relasi disimpan sebagai data tersendiri. | Pasangan penilai–target **dihitung otomatis** dari jabatan dan bidang (`User::canEvaluate`). |
| Relasi bisa diubah, ditambah, atau dinonaktifkan kapan saja. | Pasangan dibekukan menjadi **tugas penilaian** saat periode dibuka (`PeriodWorkflow`). Bila struktur berubah, periode yang ditutup tidak dapat dibuka kembali, dan Admin perlu membuat periode baru. |
| "Hubungan setingkat atau lintas unit tidak ditentukan melalui asumsi sistem." | Aturan hubungan **ditetapkan di sistem** sesuai ketentuan instansi (tabel di bawah). |

Alasan desain ini dapat ditulis di BAB 4: perhitungan otomatis mencegah kesalahan input pasangan, membuat aturan berlaku sama untuk semua pegawai, dan mengurangi beban Admin. Admin cukup menjaga data jabatan dan bidang tetap benar.

## 2. Aturan penentuan target (untuk dimasukkan ke 4.3, misalnya setelah Tabel 4.2)

Seorang pegawai dapat menilai pegawai lain apabila seluruh syarat berikut terpenuhi:

1. Penilai dan target sama-sama aktif dan berada di instansi yang sama (Diskominfostandi).
2. Penilai tidak menilai dirinya sendiri.
3. Keduanya memiliki jabatan Kepala Dinas, Kepala Bidang, atau Staf. Admin tidak ikut menilai dan tidak dinilai.
4. Selisih jenjang paling banyak satu tingkat (setingkat, satu tingkat di atas, atau satu tingkat di bawah).
5. Keduanya berada di bidang yang sama, **kecuali** salah satunya Kepala Dinas. Kepala Dinas membawahi seluruh bidang sehingga hubungannya bersifat lintas bidang.

**Tabel 4.x Matriks hubungan penilaian**

| Penilai \ Target | Kepala Dinas | Kepala Bidang | Staf |
|---|---|---|---|
| **Kepala Dinas** | – (hanya satu jabatan) | Ya, semua bidang | Tidak (selisih dua tingkat) |
| **Kepala Bidang** | Ya | Ya, bidang yang sama* | Ya, bidang yang sama |
| **Staf** | Tidak (selisih dua tingkat) | Ya, bidang yang sama | Ya, bidang yang sama |

\* Pada struktur Diskominfostandi setiap bidang hanya memiliki satu Kepala Bidang, sehingga penilaian setingkat antar-Kepala Bidang tidak terbentuk. Hal ini sesuai dengan frasa "sesuai jenjang yang tersedia" pada BAB 1 dan BAB 3.

## 3. Pengganti Tabel 4.7

**e. Narasi skenario use case kelola bidang dan jenjang jabatan**

Narasi use case kelola bidang dan jenjang jabatan berikut ini berisi penjelasan mengenai deskripsi dan skenario yang telah dirangkum pada Tabel 4.7.

**Tabel 4.7. Narasi skenario use case kelola bidang dan jenjang jabatan**

| Identifikasi | |
|---|---|
| Nama use case | Kelola bidang dan jenjang jabatan |
| Deskripsi | Mengelola data bidang serta jabatan dan bidang setiap pegawai yang menjadi dasar sistem dalam menentukan target penilaian secara otomatis. |
| Aktor | Admin |
| Prakondisi | Admin telah login. Data pegawai sudah tersedia. |
| Pasca kondisi | Data bidang dan jenjang jabatan pegawai tersimpan. Target penilaian terbentuk otomatis sebagai tugas penilaian saat periode dibuka. |

| Skenario utama | |
|---|---|
| **Aksi aktor** | **Respon sistem** |
| 1. Membuka halaman Bidang / Subunit. | |
| | 2. Menampilkan daftar bidang beserta status aktifnya. |
| 3. Menambah atau mengubah bidang (kode, nama, status). | |
| | 4. Memvalidasi kode yang unik dan kelengkapan data, lalu menyimpan bidang. |
| 5. Membuka data pegawai dan menetapkan jabatan (Kepala Dinas, Kepala Bidang, atau Staf) serta bidangnya. | |
| | 6. Menyimpan jabatan dan bidang pegawai. |
| 7. Membuka periode penilaian. | |
| | 8. Menghitung pasangan penilai–target dari jabatan dan bidang peserta sesuai aturan hubungan penilaian, lalu menyimpannya sebagai tugas penilaian periode tersebut. |

| Skenario alternatif | |
|---|---|
| **Aksi aktor** | **Respon sistem** |
| 1. Menonaktifkan bidang yang masih memiliki peserta pada periode yang sedang dibuka. | |
| | 2. Menolak perubahan dan menampilkan pesan bahwa subunit masih memiliki peserta dalam periode dibuka. |
| 3. Membuka periode yang pesertanya tidak menghasilkan pasangan penilaian yang sah. | |
| | 4. Menolak pembukaan periode dan menampilkan pesan bahwa peserta tidak menghasilkan pasangan penilaian yang sah. |
| 5. Membuka kembali periode yang ditutup setelah jabatan atau bidang peserta berubah. | |
| | 6. Menolak pembukaan dan meminta Admin membuat periode baru agar riwayat tugas tetap utuh. |

## 4. Pengganti uraian Gbr 4.8 (Activity Diagram)

**e. Activity Diagram Kelola Bidang dan Jenjang Jabatan**

Gambar 4.8. Activity Diagram Kelola Bidang dan Jenjang Jabatan

Diagram tersebut menggambarkan alur aktivitas Admin dalam mengelola bidang dan jenjang jabatan pegawai. Admin menambah atau mengubah bidang, kemudian menetapkan jabatan dan bidang setiap pegawai. Admin tidak memasukkan pasangan penilai dan target secara manual. Ketika periode penilaian dibuka, sistem menghitung pasangan tersebut dari jabatan dan bidang peserta: selisih jenjang paling banyak satu tingkat, berada pada bidang yang sama kecuali untuk Kepala Dinas, dan tanpa penilaian diri sendiri. Pasangan yang memenuhi aturan disimpan sebagai tugas penilaian. Jika tidak ada pasangan yang sah, pembukaan periode ditolak.

Sumber diagram (PlantUML, bisa digambar ulang di draw.io dengan alur yang sama):

```plantuml
@startuml
|Admin|
start
:Membuka halaman Bidang / Subunit;
|Sistem|
:Menampilkan daftar bidang;
|Admin|
:Menambah atau mengubah bidang;
|Sistem|
if (Kode unik dan data lengkap?) then (ya)
  if (Bidang dinonaktifkan\ndan masih punya peserta\npada periode dibuka?) then (ya)
    :Menolak perubahan\ndan menampilkan pesan;
    stop
  else (tidak)
    :Menyimpan bidang;
  endif
else (tidak)
  :Menampilkan pesan validasi;
  stop
endif
|Admin|
:Menetapkan jabatan dan bidang pegawai;
|Sistem|
:Menyimpan data pegawai;
|Admin|
:Membuka periode penilaian;
|Sistem|
:Menghitung pasangan penilai-target\n(selisih jenjang <= 1, bidang sama\nkecuali Kepala Dinas, bukan diri sendiri);
if (Ada pasangan yang sah?) then (ya)
  :Menyimpan pasangan sebagai tugas penilaian;
  :Mengubah status periode menjadi dibuka;
else (tidak)
  :Menolak pembukaan periode;
endif
stop
@enduml
```

## 5. Pengganti uraian Gbr 4.20 (Sequence Diagram)

**e. Sequence Diagram Kelola Bidang dan Jenjang Jabatan**

Gambar 4.20. Sequence Diagram Kelola Bidang dan Jenjang Jabatan

Gambar 4.20 menggambarkan sequence diagram kelola bidang dan jenjang jabatan pada sistem. Alur dimulai ketika Admin membuka halaman Bidang / Subunit. Sistem mengambil daftar bidang dari database dan menampilkannya. Admin mengirimkan data bidang baru atau perubahan bidang. Sistem memeriksa keunikan kode dan kelengkapan data. Apabila bidang akan dinonaktifkan, sistem juga memeriksa apakah bidang tersebut masih memiliki peserta pada periode yang sedang dibuka. Data yang valid disimpan ke database dan perubahan dicatat pada log aktivitas.

Selanjutnya Admin menetapkan jabatan dan bidang pegawai melalui halaman Manajemen Pegawai. Saat Admin membuka periode penilaian, sistem membaca seluruh peserta periode beserta jabatan dan bidangnya, lalu memeriksa setiap kemungkinan pasangan penilai dan target berdasarkan aturan hubungan penilaian. Pasangan yang memenuhi aturan disimpan sebagai tugas penilaian bersama salinan nama, jabatan, dan bidang pada saat itu. Dengan begitu, perubahan struktur setelah periode dibuka tidak mengubah riwayat tugas. Sistem kemudian menampilkan hasil pembukaan periode kepada Admin.

```plantuml
@startuml
actor Admin
boundary "Halaman Bidang /\nPeriode" as UI
control "WorkUnitController /\nPeriodController" as C
control "PeriodWorkflow" as W
entity "User::canEvaluate" as R
database Database as DB

Admin -> UI : Membuka halaman Bidang / Subunit
UI -> C : GET /admin/units
C -> DB : Ambil daftar bidang
DB --> C : Data bidang
C --> UI : Tampilkan daftar bidang
Admin -> UI : Simpan bidang (kode, nama, status)
UI -> C : POST /admin/units/{unit}/departments
C -> C : Validasi kode unik dan kelengkapan
alt Bidang dinonaktifkan dan punya peserta periode dibuka
  C --> UI : Tolak dan tampilkan pesan
else Valid
  C -> DB : Simpan bidang dan catat log aktivitas
  C --> UI : Pesan berhasil
end

Admin -> UI : Buka periode penilaian
UI -> C : PATCH /admin/periods/{period}/status
C -> W : transition(periode, "open")
W -> DB : Ambil peserta beserta jabatan dan bidang
loop setiap pasangan penilai dan target
  W -> R : canEvaluate(penilai, target)
  R --> W : ya / tidak
end
alt Ada pasangan yang sah
  W -> DB : Simpan tugas penilaian (dengan salinan nama, jabatan, bidang)
  W -> DB : Ubah status periode
  W --> C : Berhasil
  C --> UI : Periode dibuka
else Tidak ada pasangan
  W --> C : Gagal validasi
  C --> UI : Tampilkan pesan penolakan
end
@enduml
```

## 6. Kalimat lain di draf yang perlu disesuaikan

Nomor baris mengacu pada hasil ekstraksi teks PDF, jadi cari kalimatnya di dokumen Word.

| Lokasi | Kalimat lama | Ganti menjadi |
|---|---|---|
| Tabel 4.2, aktor Admin | "Mengelola pengguna, data pegawai, relasi jenjang, periode dan konfigurasi instrumen resmi" | "Mengelola data pegawai beserta jabatan dan bidangnya, bidang, periode, dan instrumen penilaian" (sekaligus bagian dari D4) |
| Diagram use case | Label "Kelola Relasi Jenjang" | "Kelola Bidang dan Jenjang Jabatan" |
| Daftar Gambar/Tabel | Judul Gbr 4.8, Gbr 4.20, dan Tabel 4.7 | Sesuaikan dengan judul baru |
| Narasi UC isi penilaian (sekitar Tabel 4.9) | "Pegawai telah login relasi jenjang" | "Pegawai telah login dan memiliki tugas penilaian pada periode yang dibuka" |
| Uraian sequence isi penilaian (sebelum Gbr 4.20) | "...kelayakan target tetap diperiksa melalui relasi jenjang dan periode penilaian." | "...kelayakan target tetap diperiksa berdasarkan aturan hubungan jenjang dan status periode penilaian." |
| Uraian activity isi penilaian | "Sistem memvalidasi periode, relasi, kelengkapan jawaban..." | "Sistem memvalidasi periode, kelayakan target, kelengkapan jawaban..." |

Kalimat di BAB 1 dan BAB 3 tentang "pegawai setingkat, satu tingkat di atas, dan satu tingkat di bawah sesuai jenjang yang tersedia" **sudah sesuai** dengan sistem dan tidak perlu diubah.

## 7. Bukti di kode (untuk 4.5 bila diperlukan)

- Aturan hubungan: `app/Models/User.php`, method `canEvaluate()`.
- Pembentukan tugas saat periode dibuka: `app/Services/PeriodWorkflow.php`, method `transition()`.
- Pengelolaan bidang: `app/Http/Controllers/WorkUnitController.php`, method `department()`.
- Test otomatis: `tests/Feature` (cari `canEvaluate`, `period`, dan `department`).
