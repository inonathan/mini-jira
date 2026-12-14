<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Mail\TeamInvitationMail;
use App\Models\Invitation;
use App\Models\Team;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InviteMember
{
    /** Une nouvelle invitation remplace celle qui attendait pour la même adresse. */
    public function handle(Team $team, string $email, TeamRole $role): Invitation
    {
        $token = Str::random(48);

        $team->invitations()->where('email', $email)->whereNull('accepted_at')->delete();

        $invitation = $team->invitations()->create([
            'email' => $email,
            'role' => $role,
            'token' => Invitation::hashToken($token),
            'expires_at' => now()->addDays(Invitation::LIFETIME_DAYS),
        ]);

        // Mis en file d'attente (voir TeamInvitationMail).
        Mail::to($email)->send(new TeamInvitationMail($invitation, $token));

        return $invitation;
    }
}
