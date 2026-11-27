# Prompt Evaluasi dan Perbaikan SIKAP

Evaluasi fitur yang sudah ada pada Sistem Penilaian Perilaku (SIKAP), Laravel/Blade/MySQL. Temukan masalah nyata, buktikan, lalu perbaiki dengan perubahan terkecil. Jangan menambahkan modul baru berdasarkan dugaan.

## Konteks yang Wajib Dipertahankan

- Super admin BKPSDM mengelola OPD/subunit, pegawai, instrumen dan periode; admin OPD hanya memantau OPD sendiri. Kadis, kabid dan staff menilai sesuai tugas/hak akses.
- Periode menyimpan versi instrumen dan snapshot tugas. Versi terbit tidak diedit langsung; perubahan melalui draft baru. Jangan menulis ulang laporan atau snapshot lama.
- Skala, batas kategori dan pertanyaan bersifat dinamis, termasuk skala yang memuat nol/negatif. Rumus dan kategori masih sementara, menunggu pengesahan instansi. Jangan menghasilkan keputusan promosi otomatis.
- Pertahankan sidebar, visualisasi/spider/bubble, halaman Rekap & Laporan tanpa tab dengan laporan individual di rincian pegawai, filter, impor Excel, profil dan ekspor. Riwayat tetap nonaktif.
- Jangan mengubah database aktif, akun/password, data pegawai atau file pengguna untuk pengujian. Gunakan test database dan data sintetis. Jangan menampilkan rahasia, NIP, atau data pribadi pada log/laporan.
- Pertahankan perubahan yang sudah ada. Jangan melakukan refactor menyeluruh, menambah dependency, commit atau push tanpa kebutuhan/persetujuan.

## Peta Evaluasi

1. Penilaian: pilihan awal harus kosong; nilai nol sah; seluruh pertanyaan wajib; pemulihan input setelah validasi gagal; status kirim; pengiriman ulang; penutupan periode; transaksi laporan/detail.
2. Instrumen: tambah/hapus/urut pertanyaan; makna nilai dan duplikasinya; perubahan rentang; batas kategori; penguncian versi terbit.
3. Periode: OPD/instrumen/peserta konsisten; revisi tanggal WIB tidak memotong laporan; transisi status dan snapshot tetap utuh.
4. Pegawai/impor: NIP sebagai teks; email/NIP unik; pratinjau, token kedaluwarsa dan validasi ulang; akun impor nonaktif sampai password ditetapkan.
5. Monitoring/hasil: filter, paging dan pengelompokan laporan per pegawai; snapshot historis; perhitungan laporan valid; null bukan nol; pembanding dalam periode/versi sama; tanggal WIB dan ekspor.
6. Profil/akses: pembatasan lintas OPD; kepemilikan foto; perubahan email/password; NIP tidak dapat diubah pemilik akun.

## Cara Kerja

Gunakan Systematic Debugging: telusuri tindakan pengguna -> form/JS -> route/middleware -> validasi/controller/service -> database -> tampilan/ekspor. Catat hipotesis dan reproduksi, bandingkan dengan alur yang bekerja. Tidak adanya tes bukan bukti bug.

Untuk setiap temuan isi:
- Fitur dan prioritas.
- Perilaku saat ini dan yang diharapkan.
- Langkah reproduksi dengan data sintetis.
- Bukti: tes gagal atau perilaku yang teramati, file dan akar penyebab.
- Perbaikan terkecil menurut Ponytail, termasuk seluruh pemanggil yang terdampak.
- Pengujian kasus bermasalah, alur normal, kondisi kosong/gagal dan regresi akses yang relevan.

Langsung perbaiki bug yang terbukti. Buat tes gagal sebelum mengubah kode produk. Jika UI berubah, gunakan UI UX Pro Max untuk status/loading/error, label, keyboard dan responsivitas; jangan merombak desain tanpa alasan. Pertahankan validasi server dan transaksi walaupun ada pencegahan klik ganda di browser.

Pisahkan bug terkonfirmasi, risiko yang belum direproduksi, dan pengembangan opsional. Jika cakupan terlalu luas, selesaikan satu batch prioritas yang bisa diverifikasi, lalu catat sisanya secara jelas. Jangan menyatakan seluruh sistem bebas bug.

Laporkan penyebab, perubahan, hasil tes/build, dan pemeriksaan yang belum dapat dilakukan. Jangan mengklaim pengujian browser, konkurensi MySQL, keamanan menyeluruh atau aksesibilitas penuh tanpa bukti.
