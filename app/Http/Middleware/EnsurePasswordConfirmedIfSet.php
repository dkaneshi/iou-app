<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordConfirmedIfSet
{
    public function handle(Request $request, Closure $next): Response
    {
        if (blank($request->user()?->password)) {
            return $next($request);
        }

        return app(RequirePassword::class)->handle($request, $next);
    }
}
