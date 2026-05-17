<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * Verify that the authenticated user has one of the required roles.
     * Usage in routes: middleware('role:admin') or middleware('role:admin,user')
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  One or more roles to check against
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Veuillez vous connecter pour accéder à cette page.');
        }

        $user = Auth::user();

        // Check if the user's role matches any of the required roles
        foreach ($roles as $role) {
            if ($user->role === $role) {
                return $next($request);
            }
        }

        // User doesn't have the required role — redirect to their own dashboard
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Accès non autorisé.');
        }

        return redirect()->route('user.dashboard')
            ->with('error', 'Accès non autorisé. Vous n\'avez pas les permissions nécessaires.');
    }
}
