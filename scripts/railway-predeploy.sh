#!/bin/sh
# Pre-deploy Railway: dijalankan setelah build dan sebelum versi baru menerima pengunjung.
# Bila salah satu perintah gagal, deploy dibatalkan dan versi lama tetap berjalan.
set -e

php artisan migrate --force

# Isi data demo skripsi sekali saja: set SIKAP_SEED_DEMO=true untuk satu kali deploy, lalu hapus.
# ThesisDemoSeeder melewati database yang sudah berisi akun, jadi tidak menimpa data.
if [ "${SIKAP_SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --class=ThesisDemoSeeder --force
fi
