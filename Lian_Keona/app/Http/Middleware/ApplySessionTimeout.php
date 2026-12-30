<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Must run before the session starts, because the session reads its lifetime once.
 */
class ApplySessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['session.lifetime' => (int) Setting::read('session_timeout')]);

        return $next($request);
    }
}
