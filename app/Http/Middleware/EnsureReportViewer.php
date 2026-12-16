<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Admin dan Pimpinan (Kadis) dapat membaca visualisasi, rekap, dan ekspor laporan. */
class EnsureReportViewer
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->canViewReports(), 403);

        return $next($request);
    }
}
