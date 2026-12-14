<?php

namespace App\Actions\Teams;

use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptInvitation
{
    public function handle(User $user, Invitation $invitation): Team
    {
        return DB::transaction(function () use ($user, $invitation) {
            $invitation = Invitation::query()->with('team')->lockForUpdate()->findOrFail($invitation->id);

            if (! $invitation->isPending()) {
                throw ValidationException::withMessages([
                    'invitation' => 'Cette invitation n’est plus valide.',
                ]);
            }

            if ($invitation->team->roleOf($user) === null) {
                $invitation->team->addMember($user, $invitation->role);
            }

            $invitation->update(['accepted_at' => now()]);

            // Le lien a été reçu à cette adresse : elle est donc vérifiée.
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            return $invitation->team;
        });
    }
}
