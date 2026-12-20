<?php

namespace App\Http\Controllers;

use App\Actions\Demo\StartDemoSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    /** « Essayer la démo » : un espace neuf pour ce visiteur, puis connexion directe sur son tableau. */
    public function start(Request $request, StartDemoSession $start): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        // Une personne déjà connectée garde sa session : la démo ne remplace jamais un vrai compte.
        if ($request->user() !== null) {
            return redirect()->route('dashboard');
        }

        $demo = $start->handle();

        Auth::login($demo->visitor);
        $request->session()->regenerate();

        return redirect()->route('teams.projects.board', [$demo->team, $demo->project]);
    }
}
