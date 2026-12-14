<?php

namespace App\Policies;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class MembershipPolicy
{
    public function update(User $user, Membership $membership): Response
    {
        return Gate::forUser($user)->inspect('manageMembers', $membership->team);
    }

    /** Un administrateur retire un membre ; chacun peut quitter l'équipe. */
    public function delete(User $user, Membership $membership): Response
    {
        if ($membership->user_id === $user->id) {
            return Response::allow();
        }

        return Gate::forUser($user)->inspect('manageMembers', $membership->team);
    }
}
