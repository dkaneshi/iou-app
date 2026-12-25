<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUsernameIsSet
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && blank($user->username) && ! $request->routeIs('complete-profile', 'logout')) {
            return redirect()->route('complete-profile');
        }

        return $next($request);
    }
}
