<?php

namespace App\Actions\Comments;

use App\Models\Comment;
use App\Models\Membership;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CommentNotification;
use App\Notifications\MentionNotification;
use App\Support\Mentions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AddComment
{
    public function handle(Ticket $ticket, User $author, string $body): Comment
    {
        return DB::transaction(function () use ($ticket, $author, $body) {
            $comment = $ticket->comments()->create(['user_id' => $author->id, 'body' => $body]);

            $mentioned = $this->teamMembers($ticket, Mentions::userIds($body))->reject(fn (User $user) => $user->id === $author->id);
            $comment->mentions()->sync($mentioned->pluck('id')->all());

            foreach ($mentioned as $user) {
                $user->notify(new MentionNotification($ticket, $author, $comment));
            }

            // Les personnes qui suivent le ticket, sauf l'auteur et celles déjà prévenues par la mention.
            $followers = $this->teamMembers($ticket, array_filter([$ticket->assignee_id, $ticket->reporter_id]))
                ->reject(fn (User $user) => $user->id === $author->id || $mentioned->contains('id', $user->id));

            foreach ($followers as $user) {
                $user->notify(new CommentNotification($ticket, $author, $comment));
            }

            return $comment;
        });
    }

    /**
     * Membres actuels de l'équipe parmi ces identifiants (les comptes supprimés et les anciens membres sont écartés).
     *
     * @param  array<int, int>  $userIds
     * @return Collection<int, User>
     */
    private function teamMembers(Ticket $ticket, array $userIds)
    {
        if ($userIds === []) {
            return collect();
        }

        $ticket->loadMissing('project');

        return Membership::query()
            ->where('team_id', $ticket->project->team_id)
            ->whereIn('user_id', $userIds)
            ->with('user')
            ->get()
            ->map(fn (Membership $membership) => $membership->user)
            ->filter(fn (User $user) => ! $user->trashed())
            ->values();
    }
}
