<?php

namespace App\Rules;

use App\Models\Membership;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** La valeur doit être l'identifiant d'un compte actif membre de l'équipe. */
class TeamMember implements ValidationRule
{
    public function __construct(private int $teamId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isMember = Membership::query()
            ->where('team_id', $this->teamId)
            ->where('user_id', $value)
            ->whereHas('user')
            ->exists();

        if (! $isMember) {
            $fail('Cette personne ne fait pas partie de l’équipe.');
        }
    }
}
