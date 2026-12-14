<?php

namespace App\Notifications;

class MentionNotification extends CommentNotification
{
    protected function preference(): string
    {
        return 'mentioned';
    }

    protected function subject(): string
    {
        return 'Vous êtes mentionné';
    }

    protected function line(): string
    {
        return 'vous a mentionné dans un commentaire.';
    }
}
