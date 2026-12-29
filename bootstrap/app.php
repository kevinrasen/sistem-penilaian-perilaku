<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Laravel 11 selalu memuat vendor/laravel/framework/config/database.php, yang memakai
// PDO::MYSQL_ATTR_SSL_CA (deprecated di PHP 8.5). Peringatan itu muncul sebelum penangan
// error Laravel aktif, sehingga tercetak ke halaman. Sembunyikan E_DEPRECATED hanya pada fase
// ini; HandleExceptions mengembalikan error_reporting(-1) dan mencatat deprecation ke log.
// Hapus setelah upgrade ke Laravel 12.
if (PHP_VERSION_ID >= 80500) {
    error_reporting(error_reporting() & ~E_DEPRECATED);
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di hosting seperti Railway, HTTPS diterima proxy lalu diteruskan ke aplikasi. Isi
        // TRUSTED_PROXIES=* agar Laravel membaca X-Forwarded-Proto dan membuat URL https.
        // Di lokal variabel ini kosong, sehingga header tersebut tidak dipercaya.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        $middleware->append(\App\Http\Middleware\NoIndexInDemo::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
