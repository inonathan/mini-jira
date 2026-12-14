<?php

use App\Enums\SprintStatus;
use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Ticket;
use App\Models\User;

$payload = ['name' => 'Sprint 7', 'goal' => 'Un objectif', 'starts_on' => '2026-12-14', 'ends_on' => '2026-12-27'];

test('seuls administrateurs et gestionnaires créent un sprint', function (TeamRole $role, bool $allowed) use ($payload) {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $actor = match ($role) {
        TeamRole::Admin => $admin,
        TeamRole::Manager => $manager,
        TeamRole::Developer => $developer,
    };

    $this->actingAs($actor)->post(projectRoute('teams.projects.sprints.store', $project), $payload)
        ->assertStatus($allowed ? 302 : 403);

    expect($project->sprints()->count())->toBe($allowed ? 1 : 0);
})->with([
    'administrateur' => [TeamRole::Admin, true],
    'gestionnaire' => [TeamRole::Manager, true],
    'développeur' => [TeamRole::Developer, false],
]);

test('un sprint refuse des dates incohérentes et un nom déjà pris', function () use ($payload) {
    [$project, , $manager] = projectWithRoles();
    Sprint::factory()->for($project)->create(['name' => 'Sprint 7']);

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.store', $project), $payload)
        ->assertSessionHasErrors('name');
    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.store', $project), [...$payload, 'name' => 'Autre', 'ends_on' => '2026-12-01'])
        ->assertSessionHasErrors('ends_on');
});

test('un projet archivé n’accepte plus de sprint', function () use ($payload) {
    [$team, , $manager] = teamWithRoles();
    $project = Project::factory()->archived()->for($team)->create();

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.store', $project), $payload)->assertForbidden();
});

test('un seul sprint peut être actif à la fois', function () {
    [$project, , $manager] = projectWithRoles();
    $first = Sprint::factory()->for($project)->create();
    $second = Sprint::factory()->for($project)->create();

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.start', $project, sprint: $first))->assertSessionHasNoErrors();
    expect($first->fresh()->status())->toBe(SprintStatus::Active);

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.start', $project, sprint: $second))->assertSessionHasErrors('sprint');
    expect($second->fresh()->status())->toBe(SprintStatus::Planned);
});

test('un sprint déjà démarré ne redémarre pas', function () {
    [$project, , $manager] = projectWithRoles();
    $sprint = Sprint::factory()->active()->for($project)->create();

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.start', $project, sprint: $sprint))->assertSessionHasErrors('sprint');
});

test('terminer un sprint renvoie les tickets non terminés au backlog', function () {
    [$project, , $manager] = projectWithRoles();
    $sprint = Sprint::factory()->active()->for($project)->create(['name' => 'Sprint 2']);
    $done = Ticket::factory()->for($project)->create(['number' => 1, 'status' => TicketStatus::Done, 'sprint_id' => $sprint->id]);
    $open = Ticket::factory()->for($project)->create(['number' => 2, 'status' => TicketStatus::InReview, 'sprint_id' => $sprint->id]);

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.complete', $project, sprint: $sprint))->assertSessionHasNoErrors();

    expect($sprint->fresh()->status())->toBe(SprintStatus::Completed)
        ->and($done->fresh()->sprint_id)->toBe($sprint->id)
        ->and($open->fresh()->sprint_id)->toBeNull()
        ->and($open->events()->where('type', 'sprint')->sole()->old_value)->toBe('Sprint 2');
});

test('on ne termine qu’un sprint en cours', function () {
    [$project, , $manager] = projectWithRoles();
    $planned = Sprint::factory()->for($project)->create();

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.complete', $project, sprint: $planned))->assertSessionHasErrors('sprint');
});

test('un sprint terminé ne se modifie plus', function () use ($payload) {
    [$project, , $manager] = projectWithRoles();
    $sprint = Sprint::factory()->completed()->for($project)->create();

    $this->actingAs($manager)->patch(projectRoute('teams.projects.sprints.update', $project, sprint: $sprint), $payload)->assertSessionHasErrors('name');
});

test('seul un sprint planifié se supprime et libère ses tickets', function () {
    [$project, , $manager] = projectWithRoles();
    $planned = Sprint::factory()->for($project)->create();
    $active = Sprint::factory()->active()->for($project)->create();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'sprint_id' => $planned->id]);

    $this->actingAs($manager)->delete(projectRoute('teams.projects.sprints.destroy', $project, sprint: $active))->assertSessionHasErrors('sprint');
    expect(Sprint::query()->whereKey($active->id)->exists())->toBeTrue();

    $this->actingAs($manager)->delete(projectRoute('teams.projects.sprints.destroy', $project, sprint: $planned))->assertSessionHasNoErrors();
    expect(Sprint::query()->whereKey($planned->id)->exists())->toBeFalse()
        ->and($ticket->fresh()->sprint_id)->toBeNull();
});

test('placer un ticket dans un sprint : droits, historique et limites', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $sprint = Sprint::factory()->for($project)->create(['name' => 'Sprint 3']);
    $done = Sprint::factory()->completed()->for($project)->create();
    $foreign = Sprint::factory()->create();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $url = projectRoute('teams.projects.tickets.sprint', $project, $ticket);

    $this->actingAs($developer)->patch($url, ['sprint_id' => $sprint->id])->assertForbidden();

    $this->actingAs($manager)->patch($url, ['sprint_id' => $sprint->id])->assertSessionHasNoErrors();
    expect($ticket->fresh()->sprint_id)->toBe($sprint->id)
        ->and($ticket->events()->where('type', 'sprint')->sole()->new_value)->toBe('Sprint 3');

    $this->actingAs($manager)->patch($url, ['sprint_id' => $done->id])->assertSessionHasErrors('sprint_id');
    $this->actingAs($manager)->patch($url, ['sprint_id' => $foreign->id])->assertSessionHasErrors('sprint_id');

    $this->actingAs($manager)->patch($url, ['sprint_id' => null])->assertSessionHasNoErrors();
    expect($ticket->fresh()->sprint_id)->toBeNull();
});

test('un sprint d’une autre équipe est introuvable', function () {
    [$project, , $manager] = projectWithRoles();
    $foreign = Sprint::factory()->create();

    $this->actingAs($manager)->post(projectRoute('teams.projects.sprints.start', $project, sprint: $foreign))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(projectRoute('teams.projects.sprints.index', $project))->assertNotFound();
});

test('la page des sprints montre l’avancement', function () {
    [$project, , , $developer] = projectWithRoles();
    $sprint = Sprint::factory()->active()->for($project)->create();
    Ticket::factory()->for($project)->create(['number' => 1, 'status' => TicketStatus::Done, 'points' => 5, 'sprint_id' => $sprint->id]);
    Ticket::factory()->for($project)->create(['number' => 2, 'status' => TicketStatus::Todo, 'sprint_id' => $sprint->id]);
    Ticket::factory()->for($project)->create(['number' => 3]);

    $this->actingAs($developer)->get(projectRoute('teams.projects.sprints.index', $project))
        ->assertInertia(fn ($page) => $page
            ->component('projects/sprints')
            ->where('sprints.0.tickets_count', 2)
            ->where('sprints.0.done_count', 1)
            ->where('sprints.0.points_total', 5)
            ->where('backlog_count', 1)
            ->where('can.manage', false)
            ->etc());
});
