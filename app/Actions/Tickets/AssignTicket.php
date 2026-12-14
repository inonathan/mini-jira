<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Support\Facades\DB;

class AssignTicket
{
    public function handle(Ticket $ticket, User $actor, ?int $assigneeId): Ticket
    {
        if ($ticket->assignee_id === $assigneeId) {
            return $ticket;
        }

        return DB::transaction(function () use ($ticket, $actor, $assigneeId) {
            $old = $ticket->assignee_id;

            $ticket->update(['assignee_id' => $assigneeId]);

            TicketEvent::record($ticket, $actor, 'assignee', $old === null ? null : (string) $old, $assigneeId === null ? null : (string) $assigneeId);

            if ($assigneeId !== null && $assigneeId !== $actor->id) {
                User::query()->find($assigneeId)?->notify(new TicketAssignedNotification($ticket, $actor));
            }

            return $ticket;
        });
    }
}
