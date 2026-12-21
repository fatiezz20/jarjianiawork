<?php

namespace App\Http\Middleware;

use App\Models\TransportLienPartage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TransportShareAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $hash = hash('sha256', $request->route('token'));
        $lien = TransportLienPartage::query()->with('transport.groupe.voyage')
            ->where('token_hash', $hash)->whereNull('revoked_at')->where('expires_at', '>', now())->firstOrFail();
        abort_unless($lien->transport->disponible(), 404);
        $session = $request->session();

        if ($session->get('transport_share_id') !== $lien->id) {
            $session->forget(['_old_input', 'errors', 'success']);
            $session->put('transport_share_id', $lien->id);
        }

        $lien->update(['last_used_at' => now()]);
        $request->attributes->set('transportShare', $lien);

        return $next($request);
    }
}
