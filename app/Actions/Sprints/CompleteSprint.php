<?php

namespace App\Actions\Sprints;

use App\Enums\SprintStatus;
use App\Enums\TicketStatus;
use App\Models\Sprint;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteSprint
{
    /**
     * Les tickets terminés restent dans le sprint ; les autres retournent au backlog.
     *
     * @return int Nombre de tickets renvoyés au backlog.
     */
    public function handle(Sprint $sprint, User $actor): int
    {
        return DB::transaction(function () use ($sprint, $actor) {
            $sprint->refresh();

            if ($sprint->status() !== SprintStatus::Active) {
                throw ValidationException::withMessages(['sprint' => 'Seul un sprint en cours peut être terminé.']);
            }

            $unfinished = $sprint->tickets()->where('status', '!=', TicketStatus::Done->value)->get();

            foreach ($unfinished as $ticket) {
                $ticket->update(['sprint_id' => null]);
                TicketEvent::record($ticket, $actor, 'sprint', $sprint->name, null);
            }

            $sprint->update(['completed_at' => now()]);

            return $unfinished->count();
        });
    }
}
