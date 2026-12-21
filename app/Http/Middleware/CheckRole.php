<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $user = $request->user();

        // Admin has access to everything
        if ($user->isAdmin()) {
            return $next($request);
        }

        // Check if user's role is in the permitted roles
        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        // Redirect based on user's actual role if unauthorized
        if ($user->isWaiter()) {
            return redirect()->route('waiter.dashboard')->with('error', 'No tienes permiso para acceder a esa sección.');
        }

        if ($user->isCook()) {
            return redirect()->route('kitchen.index')->with('error', 'No tienes permiso para acceder a esa sección.');
        }

        if ($user->isBartender()) {
            return redirect()->route('bar.index')->with('error', 'No tienes permiso para acceder a esa sección.');
        }

        if ($user->isCashier()) {
            return redirect()->route('cashier.index')->with('error', 'No tienes permiso para acceder a esa sección.');
        }

        abort(403, 'Acceso denegado: rol no autorizado.');
    }
}
