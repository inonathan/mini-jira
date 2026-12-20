<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité sur toutes les réponses.
 *
 * La politique CSP (Content-Security-Policy) n'est active qu'en production :
 * en développement, le serveur Vite sert les scripts depuis un autre port.
 */
class SecurityHeaders
{
    /**
     * Empreintes des feuilles de style que deux bibliothèques injectent au démarrage, sans pouvoir porter de nonce :
     * Sonner (notifications à l'écran) et nprogress (barre de chargement d'Inertia).
     *
     * Elles changent si ces bibliothèques (ou la couleur de la barre, dans app.tsx) changent. Sans mise à jour,
     * les notifications et la barre s'affichent sans style. Pour les recalculer : ouvrir le site en production,
     * lire dans la console du navigateur les messages « Applying inline style violates… » : chacun donne l'empreinte
     * à copier ici.
     *
     * @var list<string>
     */
    private const array INJECTED_STYLE_HASHES = [
        'sha256-StEaX+se6YS7pqjzrzMIA0KaX9zF/8zAhvQXZAe5epY=', // Sonner
        'sha256-iC2UiP4u9ZpZ8bDLE4YV3TQlALHa11ck4kZpcjusKjc=', // nprogress (Inertia), couleur #1f4fc4
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $production = app()->isProduction();

        if ($production) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($production) {
            $nonce = Vite::cspNonce();
            $styleHashes = implode(' ', array_map(fn (string $hash) => "'{$hash}'", self::INJECTED_STYLE_HASHES));

            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'nonce-{$nonce}' {$styleHashes}",
                "style-src-attr 'unsafe-inline'",
                "img-src 'self' data:",
                "font-src 'self' data:",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]));
        }

        return $response;
    }
}
