<?php

namespace App\Actions\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Support\Facades\DB;

class CreateTicket
{
    /**
     * Le numéro vient du compteur du projet, verrouillé le temps de la
     * transaction : deux créations simultanées n'obtiennent jamais le même.
     *
     * @param  array{title: string, description?: string|null, priority: string, points?: int|null, assignee_id?: int|null, label_ids?: list<int>}  $data
     */
    public function handle(Project $project, User $reporter, array $data): Ticket
    {
        return DB::transaction(function () use ($project, $reporter, $data) {
            $locked = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $number = $locked->next_ticket_number;
            $locked->increment('next_ticket_number');

            $ticket = $locked->tickets()->create([
                'number' => $number,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => TicketStatus::Todo,
                'priority' => TicketPriority::from($data['priority']),
                'points' => $data['points'] ?? null,
                'assignee_id' => $data['assignee_id'] ?? null,
                'reporter_id' => $reporter->id,
                'position' => (int) $locked->tickets()->where('status', TicketStatus::Todo->value)->max('position') + 1,
            ]);

            $ticket->labels()->sync($data['label_ids'] ?? []);

            TicketEvent::record($ticket, $reporter, 'created');

            if ($ticket->assignee_id !== null) {
                TicketEvent::record($ticket, $reporter, 'assignee', null, (string) $ticket->assignee_id);

                if ($ticket->assignee_id !== $reporter->id) {
                    User::query()->find($ticket->assignee_id)?->notify(new TicketAssignedNotification($ticket, $reporter));
                }
            }

            return $ticket;
        });
    }
}
