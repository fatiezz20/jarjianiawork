<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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

        if (app()->environment('local', 'testing') && $user === null) {
            return $next($request);
        }

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            return redirect()->route('login');
        }

        if (Gate::denies('access-module', [$module])) {
            abort(403, 'Vous n’avez pas accès à ce module.');
        }

        $routeName = $request->route()?->getName();
        $isFormPage = is_string($routeName)
            && (str_ends_with($routeName, '.create') || str_ends_with($routeName, '.edit'));
        $isDestinationManagerProgrammeAction = $user->isDestinationManager()
            && $module === 'programmes'
            && (($routeName === 'programmes.edit' && in_array($request->method(), ['GET', 'HEAD'], true))
                || ($routeName === 'programmes.update' && $request->isMethod('PUT')));

        if (Gate::denies('manage-module', [$module])
            && (! in_array($request->method(), ['GET', 'HEAD'], true) || $isFormPage)
            && ! $isDestinationManagerProgrammeAction) {
            abort(403, 'Cette action n’est pas autorisée pour le rôle Destination Manager.');
        }

        return $next($request);
    }
}
