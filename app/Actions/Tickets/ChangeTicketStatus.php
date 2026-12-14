<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Models\Membership;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Notifications\TicketStatusChangedNotification;
use Illuminate\Support\Facades\DB;

class ChangeTicketStatus
{
    public function handle(Ticket $ticket, User $actor, TicketStatus $status): Ticket
    {
        if ($ticket->status === $status) {
            return $ticket;
        }

        return DB::transaction(function () use ($ticket, $actor, $status) {
            $old = $ticket->status;

            // Le ticket arrive en bas de sa nouvelle colonne.
            $ticket->update([
                'status' => $status,
                'position' => (int) Ticket::query()
                    ->where('project_id', $ticket->project_id)
                    ->where('status', $status->value)
                    ->max('position') + 1,
            ]);

            TicketEvent::record($ticket, $actor, 'status', $old->value, $status->value);

            $this->tellReporter($ticket, $actor, $status);

            return $ticket;
        });
    }

    /** La personne qui a créé le ticket est prévenue (si elle le souhaite), sauf si c'est elle qui le déplace. */
    private function tellReporter(Ticket $ticket, User $actor, TicketStatus $status): void
    {
        if ($ticket->reporter_id === null || $ticket->reporter_id === $actor->id) {
            return;
        }

        $ticket->loadMissing('project');

        $stillMember = Membership::query()
            ->where('team_id', $ticket->project->team_id)
            ->where('user_id', $ticket->reporter_id)
            ->exists();

        if ($stillMember) {
            User::query()->find($ticket->reporter_id)?->notify(new TicketStatusChangedNotification($ticket, $actor, $status));
        }
    }
}
