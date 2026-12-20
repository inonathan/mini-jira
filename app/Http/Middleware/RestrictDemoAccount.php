<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ce que le compte de démonstration ne peut pas faire : tout ce qui touche au compte lui-même
 * (profil, mot de passe, double authentification, clés d'accès) ou qui enverrait un courriel à une vraie adresse.
 */
class RestrictDemoAccount
{
    /** @var list<string> */
    private const ROUTES = [
        'profile.update',
        'profile.destroy',
        'user-password.update',
        'security.edit',
        'teams.invitations.store',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isDemo() && $this->isBlocked($request)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Cette action est désactivée dans la démonstration.']);

            return redirect()->to(url()->previous(route('dashboard')));
        }

        return $next($request);
    }

    private function isBlocked(Request $request): bool
    {
        return $request->routeIs(...self::ROUTES)
            || $request->is('user/*', 'passkeys', 'passkeys/*');
    }
}
