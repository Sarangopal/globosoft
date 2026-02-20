<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        // Allow login page and logout
        if ($request->routeIs('filament.admin.auth.login') || 
            $request->routeIs('filament.admin.auth.logout') ||
            !auth()->check()) {
            return $next($request);
        }

        // Check role for authenticated users
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Access denied. Admin role required.');
        }

        return $next($request);
    }
}
