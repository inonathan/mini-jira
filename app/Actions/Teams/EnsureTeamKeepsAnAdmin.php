<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Membership;
use Illuminate\Validation\ValidationException;

class EnsureTeamKeepsAnAdmin
{
    /**
     * Refuse de retirer le dernier administrateur. À appeler dans une
     * transaction : les lignes des administrateurs sont verrouillées.
     */
    public function handle(Membership $leaving): void
    {
        $adminIds = Membership::query()
            ->where('team_id', $leaving->team_id)
            ->where('role', TeamRole::Admin)
            ->lockForUpdate()
            ->pluck('id');

        if ($adminIds->count() === 1 && $adminIds->contains($leaving->id)) {
            throw ValidationException::withMessages([
                'role' => 'Une équipe doit garder au moins un administrateur. Nommez-en un autre d’abord.',
            ]);
        }
    }
}
