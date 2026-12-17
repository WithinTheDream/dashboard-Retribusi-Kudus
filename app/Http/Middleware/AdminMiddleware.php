<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        if (! auth()->user()->canAccessAdminPanel()) {
            abort(403, 'Anda tidak memiliki akses ke Dashboard Admin.');
        }

        return $next($request);
    }
}
