<?php

namespace App\Actions\Sprints;

use App\Enums\SprintStatus;
use App\Models\Sprint;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteSprint
{
    /** Seul un sprint planifié se supprime ; ses tickets retournent au backlog. */
    public function handle(Sprint $sprint, User $actor): void
    {
        DB::transaction(function () use ($sprint, $actor) {
            if ($sprint->status() !== SprintStatus::Planned) {
                throw ValidationException::withMessages(['sprint' => 'Un sprint démarré ne se supprime pas : son historique est conservé.']);
            }

            foreach ($sprint->tickets()->get() as $ticket) {
                TicketEvent::record($ticket, $actor, 'sprint', $sprint->name, null);
            }

            $sprint->delete();
        });
    }
}
