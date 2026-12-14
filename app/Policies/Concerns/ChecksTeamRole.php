<?php

namespace App\Policies\Concerns;

use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Auth\Access\Response;

trait ChecksTeamRole
{
    protected function roleIn(User $user, int $teamId): ?TeamRole
    {
        return Membership::query()
            ->where('team_id', $teamId)
            ->where('user_id', $user->id)
            ->first()?->role;
    }

    /**
     * L'équipe d'abord (404 pour une personne extérieure), le rôle ensuite.
     *
     * @param  list<TeamRole>  $allowed
     */
    protected function allowRoles(User $user, int $teamId, array $allowed, string $message = 'Votre rôle ne permet pas cette action.'): Response
    {
        $role = $this->roleIn($user, $teamId);

        if ($role === null) {
            return Response::denyAsNotFound();
        }

        return in_array($role, $allowed, true) ? Response::allow() : Response::deny($message);
    }
}
