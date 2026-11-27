# Foto dan Identitas Demo

BKPSDM dapat membuka Perangkat Daerah > Ubah OPD atau Manajemen Pegawai > Edit untuk mengunggah foto. Form tambah juga menerima foto. Pilih file untuk melihat pratinjau, lalu Simpan; centang Hapus foto untuk menghapusnya saat penyimpanan. Foto baru diprioritaskan jika unggahan dan pilihan hapus dikirim bersamaan.

File foto berada di penyimpanan privat. Database menyimpan `users.photo_path` dan `work_units.logo_path`, bukan isi gambar. Penggantian file gagal tidak mengubah data lama; file unggahan baru dibersihkan jika transaksi gagal. Aset lama di luar direktori unggahan baru atau yang masih dipakai record lain tetap dipertahankan.

Kode instansi baru disimpan pada `work_units.institution_code`. Kode OPD seperti DISKOMINFOSTANDI tetap menjadi pengenal untuk impor pegawai. Pengguna dapat mengganti kode instansi demo melalui form OPD dan NIP melalui form pegawai.

## Mengisi Data Demo

Gunakan PHP 8.3 yang dipakai project:

```powershell
& 'C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe' artisan migrate --path=database/migrations/2026_11_27_000001_add_institution_code_to_work_units.php
& 'C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe' artisan demo:fill-identities --dry-run
& 'C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe' artisan demo:fill-identities
```

Perintah hanya mengisi kolom kosong dan menyimpan rencana perubahan di `storage/app/private/demo-identities/*.json`. Rencana mencatat ID record, nilai sebelumnya, serta nilai dummy yang diterapkan; tidak memuat nama, email, atau password. Jika transaksi gagal, rencana tersebut bukan bukti perubahan sudah tersimpan. Cocokkan dengan nilai database sebelum pemulihan.

NIP dummy terdiri dari 18 digit dengan awalan 00000000, yang bukan tanggal lahir valid untuk NIP resmi. Kode instansi dummy berawalan DEMO-OPD-. Keduanya digunakan untuk demonstrasi dan harus diganti dengan data resmi saat tersedia. Akun administratif tidak diberi NIP otomatis. Perintah tidak membuat pegawai, OPD, foto, atau password baru.

Untuk mengembalikan kolom yang diisi oleh perintah, gunakan catatan perubahan dan pulihkan hanya record yang nilainya masih sama dengan nilai `new`. Ini mencegah pemulihan menimpa identitas resmi yang mungkin sudah diperbarui kemudian.
