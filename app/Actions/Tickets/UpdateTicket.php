<?php

namespace App\Actions\Tickets;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateTicket
{
    /**
     * @param  array{title: string, description?: string|null, priority: string, points?: int|null, label_ids?: list<int>}  $data
     */
    public function handle(Ticket $ticket, User $actor, array $data): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $data) {
            $oldPriority = $ticket->priority;
            $newPriority = TicketPriority::from($data['priority']);

            $ticket->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $newPriority,
                'points' => $data['points'] ?? null,
            ]);

            if ($oldPriority !== $newPriority) {
                TicketEvent::record($ticket, $actor, 'priority', $oldPriority->value, $newPriority->value);
            }

            $this->syncLabels($ticket, $actor, $data['label_ids'] ?? []);

            return $ticket;
        });
    }

    /** @param  list<int>  $labelIds */
    private function syncLabels(Ticket $ticket, User $actor, array $labelIds): void
    {
        $names = fn (): string => $ticket->labels()->orderBy('name')->pluck('name')->join(', ');

        $before = $names();
        $ticket->labels()->sync($labelIds);
        $after = $names();

        if ($before !== $after) {
            TicketEvent::record($ticket, $actor, 'labels', $before, $after);
        }
    }
}
