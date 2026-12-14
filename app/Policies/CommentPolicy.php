<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Comment;
use App\Models\User;
use App\Policies\Concerns\ChecksTeamRole;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    use ChecksTeamRole;

    /** Seul l'auteur modifie son commentaire. */
    public function update(User $user, Comment $comment): Response
    {
        $response = $this->base($user, $comment);

        if ($response->denied()) {
            return $response;
        }

        return $comment->user_id === $user->id ? Response::allow() : Response::deny('Seul l’auteur modifie un commentaire.');
    }

    /** L'auteur et les administrateurs de l'équipe suppriment. */
    public function delete(User $user, Comment $comment): Response
    {
        $response = $this->base($user, $comment);

        if ($response->denied()) {
            return $response;
        }

        $isAdmin = $this->roleIn($user, $comment->ticket->project->team_id) === TeamRole::Admin;

        return $comment->user_id === $user->id || $isAdmin
            ? Response::allow()
            : Response::deny('Seuls l’auteur et les administrateurs suppriment un commentaire.');
    }

    private function base(User $user, Comment $comment): Response
    {
        $comment->loadMissing('ticket.project');
        $project = $comment->ticket->project;

        $response = $this->allowRoles($user, $project->team_id, TeamRole::cases());

        if ($response->denied()) {
            return $response;
        }

        return $project->isArchived() ? Response::deny('Ce projet est archivé : il est en lecture seule.') : $response;
    }
}
