<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\AcceptInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\AcceptInvitationRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcceptInvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = Invitation::query()
            ->with('team')
            ->where('token', Invitation::hashToken($token))
            ->first();

        $pending = $invitation !== null && $invitation->isPending();
        $user = $request->user();

        // Après connexion ou inscription, on revient sur cette page.
        if ($pending && $user === null) {
            $request->session()->put('url.intended', $request->url());
        }

        return Inertia::render('invitations/show', [
            'token' => $token,
            'invitation' => $pending ? [
                'team' => $invitation->team->name,
                'email' => $invitation->email,
                'role' => $invitation->role->label(),
            ] : null,
            'matches' => $pending && $user !== null && $invitation->isFor($user),
        ]);
    }

    public function store(AcceptInvitationRequest $request, AcceptInvitation $accept): RedirectResponse
    {
        $team = $accept->handle($request->user(), $request->invitation());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Bienvenue dans l’équipe {$team->name}."]);

        return to_route('teams.show', $team);
    }
}
