<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/** Le statut d'un ticket que l'on a créé change (désactivé par défaut). */
class TicketStatusChangedNotification extends TicketNotification
{
    public function __construct(Ticket $ticket, User $actor, public TicketStatus $status)
    {
        parent::__construct($ticket, $actor);
    }

    protected function preference(): string
    {
        return 'status_changed';
    }

    protected function subject(): string
    {
        return 'Changement de statut';
    }

    protected function line(): string
    {
        return "a passé un ticket que vous avez créé à « {$this->status->label()} ».";
    }
}
