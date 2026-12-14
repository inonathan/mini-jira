<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Policies\Concerns\ChecksTeamRole;
use Illuminate\Auth\Access\Response;

class TicketPolicy
{
    use ChecksTeamRole;

    public function view(User $user, Ticket $ticket): Response
    {
        return $this->allowRoles($user, $this->projectOf($ticket)->team_id, TeamRole::cases());
    }

    public function create(User $user, Project $project): Response
    {
        return $this->write($user, $project, [TeamRole::Admin, TeamRole::Manager], 'Les développeurs ne créent pas de tickets.');
    }

    /** Titre, description, priorité, points et étiquettes. */
    public function update(User $user, Ticket $ticket): Response
    {
        return $this->write($user, $this->projectOf($ticket), TeamRole::cases());
    }

    public function changeStatus(User $user, Ticket $ticket): Response
    {
        return $this->write($user, $this->projectOf($ticket), TeamRole::cases());
    }

    public function assign(User $user, Ticket $ticket): Response
    {
        return $this->write($user, $this->projectOf($ticket), [TeamRole::Admin, TeamRole::Manager], 'Seuls les administrateurs et gestionnaires assignent un ticket.');
    }

    /** Planifier : placer un ticket dans un sprint ou le retirer. */
    public function planSprint(User $user, Ticket $ticket): Response
    {
        return $this->write($user, $this->projectOf($ticket), [TeamRole::Admin, TeamRole::Manager], 'Seuls les administrateurs et gestionnaires planifient les sprints.');
    }

    /** Commenter et joindre des fichiers : tous les rôles, sauf projet archivé. */
    public function interact(User $user, Ticket $ticket): Response
    {
        return $this->write($user, $this->projectOf($ticket), TeamRole::cases());
    }

    public function delete(User $user, Ticket $ticket): Response
    {
        return $this->write($user, $this->projectOf($ticket), [TeamRole::Admin], 'Seul un administrateur supprime un ticket.');
    }

    private function projectOf(Ticket $ticket): Project
    {
        $ticket->loadMissing('project');

        return $ticket->project;
    }

    /**
     * @param  list<TeamRole>  $roles
     */
    private function write(User $user, Project $project, array $roles, string $message = 'Votre rôle ne permet pas cette action.'): Response
    {
        $response = $this->allowRoles($user, $project->team_id, $roles, $message);

        if ($response->denied()) {
            return $response;
        }

        return $project->isArchived() ? Response::deny('Ce projet est archivé : il est en lecture seule.') : $response;
    }
}
