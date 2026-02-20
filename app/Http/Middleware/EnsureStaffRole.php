<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    public function handle(Request $request, Closure $next): Response
    {
        // Allow login page and logout
        if ($request->routeIs('filament.staff.auth.login') || 
            $request->routeIs('filament.staff.auth.logout') ||
            !auth()->check()) {
            return $next($request);
        }

        // Check role for authenticated users
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Access denied. Staff role required.');
        }

        return $next($request);
    }
}
