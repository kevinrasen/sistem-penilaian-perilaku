<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pada salinan pratinjau (APP_DEMO=true), minta mesin pencari tidak mengindeks
 * halaman mana pun, termasuk unduhan dan halaman error yang tidak memuat <meta>.
 */
class NoIndexInDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (config('app.demo')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
