<?php

namespace App\Http\Controllers;

use App\Models\WorkUnit;
use App\Services\OpdScope;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    public function logo(?WorkUnit $unit = null)
    {
        $unit = $unit ?? auth()->user()->workUnit;
        abort_unless($unit, 404);
        app(OpdScope::class)->authorizeUnit($unit->id);
        $path = $unit->logo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
