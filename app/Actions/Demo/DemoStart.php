<?php

namespace App\Actions\Demo;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;

/** Ce que reçoit un visiteur de la démonstration : son compte, son équipe et son projet d'exemple. */
final readonly class DemoStart
{
    public function __construct(
        public User $visitor,
        public Team $team,
        public Project $project,
    ) {}
}
