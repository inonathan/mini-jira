<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Mentions;
use Illuminate\Support\Str;

/** Nouveau commentaire sur un ticket que l'on suit (assigné ou auteur). */
class CommentNotification extends TicketNotification
{
    public function __construct(Ticket $ticket, User $actor, public Comment $comment)
    {
        parent::__construct($ticket, $actor);
    }

    protected function preference(): string
    {
        return 'commented';
    }

    protected function subject(): string
    {
        return 'Nouveau commentaire';
    }

    protected function line(): string
    {
        return 'a commenté un ticket.';
    }

    protected function excerpt(): ?string
    {
        return Str::limit(Mentions::plain($this->comment->body), 300);
    }
}
