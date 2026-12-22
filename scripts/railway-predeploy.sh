#!/bin/sh
# Pre-deploy Railway: dijalankan setelah build dan sebelum versi baru menerima pengunjung.
# Bila salah satu perintah gagal, deploy dibatalkan dan versi lama tetap berjalan.
set -e

php artisan migrate --force

# Isi data demo sekali saja: set SIKAP_SEED_DEMO=true untuk satu kali deploy, lalu hapus.
# MultiOpdDemoSeeder mengisi database kosong, atau menambah Super Admin dan OPD lain ke data demo
# skripsi yang sudah ada. Ia dilewati bila Super Admin sudah ada atau database berisi akun selain demo.
if [ "${SIKAP_SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --class=MultiOpdDemoSeeder --force
fi
