<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTeam
{
    /** Nombre maximal d'équipes dont une personne peut être administratrice. */
    public const MAX_ADMINISTERED_TEAMS = 10;

    /** La personne qui crée l'équipe en devient administratrice. */
    public function handle(User $user, string $name): Team
    {
        return DB::transaction(function () use ($user, $name) {
            // Verrou sur la ligne de la personne : deux créations simultanées ne dépassent pas la limite.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if ($user->memberships()->where('role', TeamRole::Admin)->count() >= self::MAX_ADMINISTERED_TEAMS) {
                throw ValidationException::withMessages([
                    'name' => 'Vous administrez déjà '.self::MAX_ADMINISTERED_TEAMS.' équipes : c’est le maximum.',
                ]);
            }

            $team = Team::create(['name' => $name, 'slug' => Team::uniqueSlug($name)]);
            $team->addMember($user, TeamRole::Admin);

            return $team;
        });
    }
}
