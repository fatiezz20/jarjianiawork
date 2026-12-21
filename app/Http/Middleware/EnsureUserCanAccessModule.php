<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessModule
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (app()->environment('local', 'testing')) {
            return $next($request);
        }

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            return redirect()->route('login');
        }

        if (! $user->canAccessModule($module)) {
            abort(403, 'Vous n’avez pas accès à ce module.');
        }

        $routeName = $request->route()?->getName();
        $isFormPage = is_string($routeName)
            && (str_ends_with($routeName, '.create') || str_ends_with($routeName, '.edit'));

        if ($user->isDestinationManager()
            && (! in_array($request->method(), ['GET', 'HEAD'], true) || $isFormPage)) {
            abort(403, 'Le rôle Destination Manager est limité à la consultation.');
        }

        return $next($request);
    }
}
