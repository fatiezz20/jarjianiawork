<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TransportWorkspaceAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('transport.portail.*', 'login', 'logout')
            || app()->environment('local', 'testing')) {
            return $next($request);
        }

        if (! $request->user()) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
