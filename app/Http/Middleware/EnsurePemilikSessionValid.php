<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

class EnsurePemilikSessionValid
{
    public function __construct(private AuthenticateSession $authenticateSession)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isPemilik()) {
            return $next($request);
        }

        return $this->authenticateSession->handle($request, $next);
    }
}
