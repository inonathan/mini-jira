<?php

namespace App\Actions\Sprints;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartSprint
{
    /** Un seul sprint actif par projet. */
    public function handle(Sprint $sprint): Sprint
    {
        return DB::transaction(function () use ($sprint) {
            // Verrou sur le projet : deux démarrages simultanés ne créent pas deux sprints actifs.
            Project::query()->whereKey($sprint->project_id)->lockForUpdate()->first();
            $sprint->refresh();

            if ($sprint->status() !== SprintStatus::Planned) {
                throw ValidationException::withMessages(['sprint' => 'Seul un sprint planifié peut démarrer.']);
            }

            $alreadyActive = Sprint::query()
                ->where('project_id', $sprint->project_id)
                ->whereNotNull('started_at')
                ->whereNull('completed_at')
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages(['sprint' => 'Un sprint est déjà en cours : terminez-le avant d’en démarrer un autre.']);
            }

            $sprint->update(['started_at' => now()]);

            return $sprint;
        });
    }
}
