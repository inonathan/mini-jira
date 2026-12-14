<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\ChangeMemberRole;
use App\Actions\Teams\RemoveMember;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\RemoveMembershipRequest;
use App\Http\Requests\Teams\UpdateMembershipRequest;
use App\Models\Membership;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MembershipController extends Controller
{
    public function update(UpdateMembershipRequest $request, Team $team, Membership $membership, ChangeMemberRole $changeRole): RedirectResponse
    {
        $changeRole->handle($membership, $request->enum('role', TeamRole::class));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rôle modifié.']);

        return back();
    }

    public function destroy(RemoveMembershipRequest $request, Team $team, Membership $membership, RemoveMember $removeMember): RedirectResponse
    {
        $isSelf = $membership->user_id === $request->user()->id;

        $removeMember->handle($membership);

        Inertia::flash('toast', ['type' => 'success', 'message' => $isSelf ? 'Vous avez quitté l’équipe.' : 'Membre retiré.']);

        return $isSelf ? to_route('teams.index') : back();
    }
}
