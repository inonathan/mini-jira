<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * L'équipe est vérifiée d'abord, le rôle ensuite. Une personne extérieure
 * reçoit une réponse 404 pour ne pas révéler l'existence de l'équipe.
 */
class TeamPolicy
{
    public function view(User $user, Team $team): Response
    {
        return $team->roleOf($user) === null ? Response::denyAsNotFound() : Response::allow();
    }

    public function update(User $user, Team $team): Response
    {
        return $this->adminOnly($user, $team);
    }

    public function delete(User $user, Team $team): Response
    {
        return $this->adminOnly($user, $team);
    }

    /** Changer les rôles et retirer des membres. */
    public function manageMembers(User $user, Team $team): Response
    {
        return $this->adminOnly($user, $team);
    }

    /** Envoyer et annuler des invitations. */
    public function invite(User $user, Team $team): Response
    {
        return $this->adminOnly($user, $team);
    }

    private function adminOnly(User $user, Team $team): Response
    {
        return match ($team->roleOf($user)) {
            null => Response::denyAsNotFound(),
            TeamRole::Admin => Response::allow(),
            default => Response::deny('Cette action est réservée aux administrateurs de l’équipe.'),
        };
    }
}
