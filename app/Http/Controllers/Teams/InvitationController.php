<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\InviteMember;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\CancelInvitationRequest;
use App\Http\Requests\Teams\StoreInvitationRequest;
use App\Models\Invitation;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class InvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, Team $team, InviteMember $invite): RedirectResponse
    {
        $invite->handle($team, $request->string('email')->toString(), $request->enum('role', TeamRole::class));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invitation envoyée.']);

        return back();
    }

    public function destroy(CancelInvitationRequest $request, Team $team, Invitation $invitation): RedirectResponse
    {
        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invitation annulée.']);

        return back();
    }
}
