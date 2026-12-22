param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8000,
    [string]$PhpPath = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe',
    # Pakai database demo SQLite (database/demo.sqlite) berisi MultiOpdDemoSeeder, bukan MySQL kerja.
    [switch]$Demo,
    # Bersama -Demo: hapus dan isi ulang database demo dari awal.
    [switch]$ResetDemo,
    # Hanya siapkan database, tanpa menyalakan server.
    [switch]$NoServe
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw 'PHP 8.3 tidak ditemukan. Tentukan executable dengan parameter -PhpPath.'
}

$phpVersion = & $PhpPath -r 'echo PHP_MAJOR_VERSION, chr(46), PHP_MINOR_VERSION;'
if ($LASTEXITCODE -ne 0 -or $phpVersion -ne '8.3') {
    throw 'Gunakan executable PHP 8.3 untuk menjalankan project ini.'
}

if ($ResetDemo -and -not $Demo) {
    throw '-ResetDemo hanya dapat dipakai bersama -Demo.'
}

Push-Location -LiteralPath $PSScriptRoot
try {
    if ($Demo) {
        # Variabel lingkungan proses mengalahkan isi .env, jadi MySQL kerja tidak tersentuh.
        $demoPath = Join-Path $PSScriptRoot 'database\demo.sqlite'
        $env:DB_CONNECTION = 'sqlite'
        $env:DB_DATABASE = $demoPath
        $fresh = $ResetDemo -or -not (Test-Path -LiteralPath $demoPath) -or (Get-Item -LiteralPath $demoPath).Length -eq 0

        # Pengaman: pastikan Laravel benar-benar membaca database demo sebelum migrate:fresh.
        if (-not (Test-Path -LiteralPath $demoPath)) {
            New-Item -ItemType File -Path $demoPath | Out-Null
        }
        $active = (& $PhpPath artisan tinker --execute "echo config('database.default'), '|', config('database.connections.sqlite.database');") -join ''
        if ($active.Trim() -ne "sqlite|$demoPath") {
            throw "Database demo tidak aktif (terbaca: $active). Hapus bootstrap/cache/config.php bila ada, lalu coba lagi."
        }

        if ($fresh) {
            Write-Host 'Mengisi database demo (MultiOpdDemoSeeder)...'
            & $PhpPath artisan migrate:fresh --seed --seeder=MultiOpdDemoSeeder --force --no-interaction
        } else {
            & $PhpPath artisan migrate --force --no-interaction
            # Database demo lama (satu OPD) ditambah Super Admin dan OPD lain; dilewati bila sudah ada.
            if ($LASTEXITCODE -eq 0) { & $PhpPath artisan db:seed --class=MultiOpdDemoSeeder --force --no-interaction }
        }
        if ($LASTEXITCODE -ne 0) {
            throw 'Menyiapkan database demo gagal. Jalankan npm run demo:reset untuk mengisi ulang.'
        }
        Write-Host "Database demo: $demoPath. Login admin@sikap.test / password."
    } else {
        # Jalankan migrasi yang tertunda sebelum server menyala, agar tabel baru (misalnya
        # activity_logs) selalu ada. Hanya migrasi baru yang dijalankan; data lama tidak diubah.
        & $PhpPath artisan migrate --no-interaction
        if ($LASTEXITCODE -ne 0) {
            throw 'Migrasi database gagal. Pastikan MySQL di Laragon sudah berjalan, lalu jalankan ulang npm run dev.'
        }
    }

    if ($NoServe) {
        exit 0
    }

    & $PhpPath artisan serve --host=127.0.0.1 "--port=$Port"
    $serverExitCode = $LASTEXITCODE
} finally {
    Pop-Location
}

exit $serverExitCode
