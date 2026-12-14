<?php

namespace App\Actions\Comments;

use App\Models\Comment;
use App\Models\Membership;
use App\Support\Mentions;
use Illuminate\Support\Facades\DB;

class UpdateComment
{
    /** Les nouvelles mentions sont enregistrées, mais personne n'est prévenu une seconde fois. */
    public function handle(Comment $comment, string $body): Comment
    {
        return DB::transaction(function () use ($comment, $body) {
            $comment->update(['body' => $body, 'edited_at' => now()]);

            $comment->loadMissing('ticket.project');
            $ids = Membership::query()
                ->where('team_id', $comment->ticket->project->team_id)
                ->whereIn('user_id', Mentions::userIds($body))
                ->pluck('user_id')
                ->all();
            $comment->mentions()->sync($ids);

            return $comment;
        });
    }
}
