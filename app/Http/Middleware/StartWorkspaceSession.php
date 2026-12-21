<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

class StartWorkspaceSession extends StartSession
{
    protected function storeCurrentUrl(Request $request, $session): void
    {
        if (! $request->routeIs('transport.portail.*')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
