<?php

use App\Enums\TeamRole;
use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Label;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/Demo', 'Feature/Foundation', 'Feature/Teams', 'Feature/Tickets');

// Les tests tournent dans une transaction : sur MySQL, l'index FULLTEXT n'y verrait pas les tickets créés.
// On teste donc la recherche « contient » (LIKE) ; la construction de la requête FULLTEXT l'est dans Unit/TicketSearchTest.
pest()->beforeEach(fn () => TicketSearch::useFullText(false))->in('Feature');

/**
 * Une équipe avec un membre de chaque rôle.
 *
 * @return array{0: Team, 1: User, 2: User, 3: User}
 */
function teamWithRoles(): array
{
    $team = Team::factory()->create();
    $users = [];

    foreach (TeamRole::cases() as $role) {
        $user = User::factory()->create();
        $team->addMember($user, $role);
        $users[] = $user;
    }

    return [$team, ...$users];
}

function membershipOf(Team $team, User $user): Membership
{
    return $team->memberships()->where('user_id', $user->id)->firstOrFail();
}

/**
 * Un projet avec un membre de chaque rôle.
 *
 * @return array{0: Project, 1: User, 2: User, 3: User}
 */
function projectWithRoles(): array
{
    [$team, $admin, $manager, $developer] = teamWithRoles();

    return [Project::factory()->for($team)->create(), $admin, $manager, $developer];
}

/** Adresse d'une route imbriquée sous un projet (équipe, projet, ticket, étiquette). */
function projectRoute(string $name, Project $project, ?Ticket $ticket = null, ?Label $label = null, ?Sprint $sprint = null, ?Comment $comment = null, ?Attachment $attachment = null): string
{
    return route($name, array_filter([
        'team' => Team::query()->findOrFail($project->team_id),
        'project' => $project,
        'ticket' => $ticket,
        'label' => $label,
        'sprint' => $sprint,
        'comment' => $comment,
        'attachment' => $attachment,
    ]));
}
