param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8000,
    [string]$PhpPath = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe'
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw 'PHP 8.3 tidak ditemukan. Tentukan executable dengan parameter -PhpPath.'
}

$phpVersion = & $PhpPath -r 'echo PHP_MAJOR_VERSION, chr(46), PHP_MINOR_VERSION;'
if ($LASTEXITCODE -ne 0 -or $phpVersion -ne '8.3') {
    throw 'Gunakan executable PHP 8.3 untuk menjalankan project ini.'
}

Push-Location -LiteralPath $PSScriptRoot
try {
    # Jalankan migrasi yang tertunda sebelum server menyala, agar tabel baru (misalnya
    # activity_logs) selalu ada. Hanya migrasi baru yang dijalankan; data lama tidak diubah.
    & $PhpPath artisan migrate --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw 'Migrasi database gagal. Pastikan MySQL di Laragon sudah berjalan, lalu jalankan ulang npm run dev.'
    }

    & $PhpPath artisan serve --host=127.0.0.1 "--port=$Port"
    $serverExitCode = $LASTEXITCODE
} finally {
    Pop-Location
}

exit $serverExitCode
