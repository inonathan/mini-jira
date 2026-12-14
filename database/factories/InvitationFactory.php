<?php

namespace Database\Factories;

use App\Enums\TeamRole;
use App\Models\Invitation;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Invitation> */
class InvitationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'email' => fake()->unique()->safeEmail(),
            'role' => TeamRole::Developer,
            'token' => Invitation::hashToken(Str::random(40)),
            'expires_at' => now()->addDays(Invitation::LIFETIME_DAYS),
        ];
    }
}
