<?php

namespace App\Notifications;

class TicketAssignedNotification extends TicketNotification
{
    protected function preference(): string
    {
        return 'assigned';
    }

    protected function subject(): string
    {
        return 'Un ticket vous est assigné';
    }

    protected function line(): string
    {
        return 'vous a assigné un ticket.';
    }
}
