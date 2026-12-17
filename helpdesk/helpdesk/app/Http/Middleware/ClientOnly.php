<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClientOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isClient(), 403, 'Clients only.');

        return $next($request);
    }
}
