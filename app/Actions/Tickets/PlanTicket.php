<?php

namespace App\Actions\Tickets;

use App\Models\Sprint;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;

class PlanTicket
{
    public function handle(Ticket $ticket, User $actor, ?Sprint $sprint): Ticket
    {
        if ($ticket->sprint_id === $sprint?->id) {
            return $ticket;
        }

        $old = $ticket->sprint?->name;
        $ticket->update(['sprint_id' => $sprint?->id]);
        TicketEvent::record($ticket, $actor, 'sprint', $old, $sprint?->name);

        return $ticket;
    }
}
