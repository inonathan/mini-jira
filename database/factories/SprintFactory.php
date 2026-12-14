<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sprint> */
class SprintFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => 'Sprint '.fake()->unique()->numberBetween(1, 9999),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(14)->toDateString(),
        ];
    }

    public function active(): static
    {
        return $this->state(['started_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(['started_at' => now()->subDays(14), 'completed_at' => now()]);
    }
}
