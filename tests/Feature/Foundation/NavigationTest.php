<?php

use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

/**
 * @return array<string, mixed>
 */
function navOf(TestResponse $response): array
{
    $nav = [];

    $response->assertInertia(function (AssertableInertia $page) use (&$nav) {
        $page->etc();
        $nav = $page->toArray()['props']['nav'];
    });

    return $nav;
}

test('le menu connaît le projet courant, le rôle et le sprint actif', function () {
    [$project, , $manager] = projectWithRoles();
    $sprint = Sprint::factory()->active()->for($project)->create(['ends_on' => now()->addDays(7)]);
    Ticket::factory()->for($project)->create(['number' => 1, 'sprint_id' => $sprint->id, 'status' => TicketStatus::Done]);
    Ticket::factory()->for($project)->create(['number' => 2, 'sprint_id' => $sprint->id, 'status' => TicketStatus::Todo]);

    $nav = navOf($this->actingAs($manager)->get(projectRoute('teams.projects.board', $project)));

    expect($nav['current']['project']['key'])->toBe($project->key)
        ->and($nav['current']['role']['value'])->toBe('manager')
        ->and($nav['current']['can_create'])->toBeTrue()
        ->and($nav['sprint'])->toMatchArray(['name' => $sprint->name, 'done' => 1, 'total' => 2])
        ->and($nav['projects'])->toHaveCount(1)
        ->and($nav['projects'][0]['open_count'])->toBe(1);
});

test('un développeur ne peut pas créer de ticket depuis la barre du haut', function () {
    [$project, , , $developer] = projectWithRoles();

    $nav = navOf($this->actingAs($developer)->get(projectRoute('teams.projects.board', $project)));

    expect($nav['current']['can_create'])->toBeFalse();
});

test('hors projet choisi, le menu ne choisit aucun projet à la place de la personne', function () {
    [, , , $developer] = projectWithRoles();

    $nav = navOf($this->actingAs($developer)->get(route('teams.index')));

    expect($nav['current'])->toBeNull()->and($nav['projects'])->toHaveCount(1);
});

test('le menu n’expose que les projets des équipes de la personne et omet les archivés', function () {
    [$project, , , $developer] = projectWithRoles();
    Project::factory()->for($project->team)->create(['archived_at' => now()]);
    Project::factory()->for(Team::factory()->create())->create();

    $nav = navOf($this->actingAs($developer)->get(route('teams.index')));

    expect($nav['projects'])->toHaveCount(1);
});

test('une personne sans équipe reçoit un menu sans projet', function () {
    $nav = navOf($this->actingAs(User::factory()->create())->get(route('teams.index')));

    expect($nav['projects'])->toBe([])->and($nav['current'])->toBeNull()->and($nav['sprint'])->toBeNull();
});

test('le projet choisi reste le projet courant sur les pages sans projet', function () {
    [$first, , $manager] = projectWithRoles();
    $first->update(['name' => 'Alpha']);
    $chosen = Project::factory()->create(['team_id' => $first->team_id, 'name' => 'Zeta']);
    $team = Team::query()->findOrFail($first->team_id);

    $this->actingAs($manager)->get(projectRoute('teams.projects.board', $chosen))->assertOk();

    foreach ([route('projects.index'), route('teams.index'), route('teams.show', $team), route('teams.members.index', $team), route('teams.roles', $team)] as $url) {
        expect(navOf($this->get($url))['current']['project']['key'])->toBe($chosen->key);
    }
});

test('le projet porté par le lien du menu l’emporte sur celui gardé en session', function () {
    [$first, , $manager] = projectWithRoles();
    $second = Project::factory()->create(['team_id' => $first->team_id]);
    $team = Team::query()->findOrFail($first->team_id);

    $this->actingAs($manager)->get(projectRoute('teams.projects.board', $second))->assertOk();

    expect(navOf($this->get(route('teams.members.index', $team).'?project='.$first->key))['current']['project']['key'])->toBe($first->key)
        ->and(navOf($this->get(route('teams.roles', $team)))['current']['project']['key'])->toBe($first->key);
});

test('un projet réclamé par le lien mais d’une autre équipe est ignoré', function () {
    [$project, , $manager] = projectWithRoles();
    $otherTeam = Team::factory()->create();
    $otherTeam->addMember($manager, TeamRole::Developer);
    $other = Project::factory()->for($otherTeam)->create();

    $nav = navOf($this->actingAs($manager)->get(route('teams.show', Team::query()->findOrFail($project->team_id)).'?project='.$other->key));

    expect($nav['current']['project'])->toBeNull();
});

test('dans une autre équipe, le menu n’affiche aucun projet tant qu’il n’est pas choisi', function () {
    [$project, , $manager] = projectWithRoles();
    $otherTeam = Team::factory()->create();
    $otherTeam->addMember($manager, TeamRole::Developer);
    Project::factory()->for($otherTeam)->create();

    $this->actingAs($manager)->get(projectRoute('teams.projects.board', $project))->assertOk();

    $nav = navOf($this->get(route('teams.show', $otherTeam)));

    expect($nav['current']['project'])->toBeNull()->and($nav['current']['team']['slug'])->toBe($otherTeam->slug);
});

test('le profil garde l’équipe et le projet où se trouvait la personne', function () {
    [$project, , $manager] = projectWithRoles();
    $otherTeam = Team::factory()->create();
    $otherTeam->addMember($manager, TeamRole::Developer);

    $this->actingAs($manager)->get(projectRoute('teams.projects.board', $project))->assertOk();
    $nav = navOf($this->get(route('profile.edit')));

    expect($nav['current']['team']['slug'])->toBe(Team::query()->findOrFail($project->team_id)->slug)
        ->and($nav['current']['project']['key'])->toBe($project->key);

    $this->get(route('teams.show', $otherTeam))->assertOk();
    $nav = navOf($this->get(route('profile.edit')));

    expect($nav['current']['team']['slug'])->toBe($otherTeam->slug)
        ->and($nav['current']['project'])->toBeNull();
});
