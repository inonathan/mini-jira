<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Attachment;
use App\Models\User;
use App\Policies\Concerns\ChecksTeamRole;
use Illuminate\Auth\Access\Response;

class AttachmentPolicy
{
    use ChecksTeamRole;

    /** Qui voit le ticket télécharge ses fichiers. */
    public function view(User $user, Attachment $attachment): Response
    {
        $attachment->loadMissing('ticket.project');

        return $this->allowRoles($user, $attachment->ticket->project->team_id, TeamRole::cases());
    }

    /** La personne qui a joint le fichier et les administrateurs le retirent. */
    public function delete(User $user, Attachment $attachment): Response
    {
        $response = $this->view($user, $attachment);

        if ($response->denied()) {
            return $response;
        }

        $project = $attachment->ticket->project;

        if ($project->isArchived()) {
            return Response::deny('Ce projet est archivé : il est en lecture seule.');
        }

        $isAdmin = $this->roleIn($user, $project->team_id) === TeamRole::Admin;

        return $attachment->user_id === $user->id || $isAdmin
            ? Response::allow()
            : Response::deny('Seuls la personne qui a joint le fichier et les administrateurs le retirent.');
    }
}
