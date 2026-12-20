<?php

namespace App\Actions\Demo;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredDemos
{
    /**
     * Supprime les comptes de démonstration expirés, leurs équipes et leurs fichiers.
     * Une équipe qui compterait aussi un compte ordinaire n'est jamais touchée.
     *
     * @return int nombre de comptes supprimés
     */
    public function handle(): int
    {
        $expired = User::withTrashed()
            ->whereNotNull('demo_expires_at')
            ->where('demo_expires_at', '<=', now())
            ->pluck('id');

        if ($expired->isEmpty()) {
            return 0;
        }

        $teamIds = Team::query()
            ->whereHas('memberships', fn ($query) => $query->whereIn('user_id', $expired))
            ->whereDoesntHave('memberships', fn ($query) => $query->whereNotIn('user_id', $expired))
            ->pluck('id');

        // Les fichiers sont effacés d'abord : la suppression des équipes retire leurs lignes en cascade.
        $paths = Attachment::query()
            ->whereIn('ticket_id', Ticket::query()
                ->whereIn('project_id', Project::query()->whereIn('team_id', $teamIds)->select('id'))
                ->select('id'))
            ->pluck('path');

        if ($paths->isNotEmpty()) {
            Storage::disk(Attachment::DISK)->delete($paths->all());
        }

        DB::transaction(function () use ($teamIds, $expired): void {
            Team::query()->whereIn('id', $teamIds)->delete();
            User::withTrashed()->whereIn('id', $expired)->forceDelete();
        });

        return $expired->count();
    }
}
