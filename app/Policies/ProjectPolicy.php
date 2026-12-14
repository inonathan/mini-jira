<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Policies\Concerns\ChecksTeamRole;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    use ChecksTeamRole;

    public function view(User $user, Project $project): Response
    {
        return $this->allowRoles($user, $project->team_id, TeamRole::cases());
    }

    public function create(User $user, Team $team): Response
    {
        return $this->allowRoles($user, $team->id, [TeamRole::Admin], 'Seul un administrateur crée des projets.');
    }

    /** Renommer, archiver et restaurer. */
    public function update(User $user, Project $project): Response
    {
        return $this->allowRoles($user, $project->team_id, [TeamRole::Admin], 'Seul un administrateur gère les projets.');
    }

    /** Créer, modifier, démarrer, terminer et supprimer des sprints. */
    public function manageSprints(User $user, Project $project): Response
    {
        $response = $this->allowRoles($user, $project->team_id, [TeamRole::Admin, TeamRole::Manager], 'Seuls les administrateurs et gestionnaires gèrent les sprints.');

        if ($response->denied()) {
            return $response;
        }

        return $project->isArchived() ? Response::deny('Ce projet est archivé : il est en lecture seule.') : $response;
    }

    public function manageLabels(User $user, Project $project): Response
    {
        return $this->allowRoles($user, $project->team_id, [TeamRole::Admin, TeamRole::Manager], 'Seuls les administrateurs et gestionnaires gèrent les étiquettes.');
    }
}
