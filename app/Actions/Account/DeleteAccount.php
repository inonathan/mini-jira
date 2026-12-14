<?php

namespace App\Actions\Account;

use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeleteAccount
{
    /**
     * Efface les données personnelles et conserve une ligne anonyme, pour que
     * l'historique garde un auteur « Utilisateur supprimé ». La suppression
     * douce ferme aussi les sessions ouvertes sur d'autres appareils.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            $blocking = $this->teamsNeedingAnotherAdmin($user);

            if ($blocking->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'account' => 'Nommez d’abord un autre administrateur pour : '.$blocking->pluck('name')->join(', ').'.',
                ]);
            }

            // Les équipes dont la personne est le seul membre disparaissent.
            Team::query()
                ->whereHas('memberships', fn ($query) => $query->where('user_id', $user->id))
                ->whereDoesntHave('memberships', fn ($query) => $query->where('user_id', '!=', $user->id))
                ->delete();

            // Les tickets assignés redeviennent libres ; un ticket « En cours »
            // sans responsable revient à « À faire ».
            Ticket::query()
                ->where('assignee_id', $user->id)
                ->where('status', TicketStatus::InProgress->value)
                ->update(['status' => TicketStatus::Todo->value]);
            Ticket::query()->where('assignee_id', $user->id)->update(['assignee_id' => null]);

            $user->memberships()->delete();
            $user->passkeys()->delete();
            Invitation::query()->where('email', $user->email)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $user->forceFill([
                'name' => 'Utilisateur supprimé',
                'email' => "supprime-{$user->id}@invalid.local",
                'email_verified_at' => null,
                'password' => Str::random(64),
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            $user->delete();
        });
    }

    /**
     * Équipes avec d'autres membres, dont la personne est le seul administrateur.
     *
     * @return Collection<int, Team>
     */
    private function teamsNeedingAnotherAdmin(User $user): Collection
    {
        return Membership::query()
            ->with('team.memberships')
            ->where('user_id', $user->id)
            ->where('role', TeamRole::Admin)
            ->get()
            ->map(fn (Membership $membership) => $membership->team)
            ->filter(function (Team $team) use ($user) {
                $others = $team->memberships->where('user_id', '!=', $user->id);

                return $others->isNotEmpty()
                    && $others->where('role', TeamRole::Admin)->isEmpty();
            })
            ->values();
    }
}
