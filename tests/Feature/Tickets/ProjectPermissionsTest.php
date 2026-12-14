<?php

use App\Enums\TeamRole;
use App\Models\Label;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;

test('seul un administrateur crée un projet', function (TeamRole $role, bool $allowed) {
    [$team, $admin, $manager, $developer] = teamWithRoles();
    $actor = match ($role) {
        TeamRole::Admin => $admin,
        TeamRole::Manager => $manager,
        TeamRole::Developer => $developer,
    };

    $response = $this->actingAs($actor)->post(route('teams.projects.store', $team), ['name' => 'Site web', 'key' => 'web']);

    if ($allowed) {
        $response->assertRedirect(route('teams.projects.show', [$team, 'WEB']));
    } else {
        $response->assertForbidden();
    }

    expect(Project::query()->count())->toBe($allowed ? 1 : 0);
})->with([
    'administrateur' => [TeamRole::Admin, true],
    'gestionnaire' => [TeamRole::Manager, false],
    'développeur' => [TeamRole::Developer, false],
]);

test('la clé du projet est validée', function (string $key) {
    [$team, $admin] = teamWithRoles();

    $this->actingAs($admin)
        ->post(route('teams.projects.store', $team), ['name' => 'Site web', 'key' => $key])
        ->assertSessionHasErrors('key');
})->with(['trop courte' => 'W', 'trop longue' => 'ABCDEF', 'chiffre' => 'W3B', 'accent' => 'ÉQP']);

test('la clé est unique dans une équipe mais pas entre équipes', function () {
    [$teamA, $adminA] = teamWithRoles();
    [$teamB, $adminB] = teamWithRoles();
    Project::factory()->for($teamA)->create(['key' => 'WEB']);

    $this->actingAs($adminA)->post(route('teams.projects.store', $teamA), ['name' => 'Autre', 'key' => 'WEB'])
        ->assertSessionHasErrors('key');

    $this->actingAs($adminB)->post(route('teams.projects.store', $teamB), ['name' => 'Autre', 'key' => 'WEB'])
        ->assertSessionHasNoErrors();
});

test('chaque membre voit les projets de son équipe, pas les autres', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $outsider = User::factory()->create();

    foreach ([$admin, $manager, $developer] as $member) {
        $this->actingAs($member)->get(projectRoute('teams.projects.show', $project))->assertOk();
    }

    $this->actingAs($outsider)->get(projectRoute('teams.projects.show', $project))->assertNotFound();
});

test('un projet d’une autre équipe est introuvable par l’adresse de la sienne', function () {
    [$teamA, $adminA] = teamWithRoles();
    [$projectB] = projectWithRoles();

    $this->actingAs($adminA)
        ->get(route('teams.projects.show', [$teamA, $projectB]))
        ->assertNotFound();
});

test('seul un administrateur renomme, archive et restaure', function (TeamRole $role, bool $allowed) {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $actor = match ($role) {
        TeamRole::Admin => $admin,
        TeamRole::Manager => $manager,
        TeamRole::Developer => $developer,
    };
    $status = $allowed ? 302 : 403;

    $this->actingAs($actor)->patch(projectRoute('teams.projects.update', $project), ['name' => 'Nouveau nom'])->assertStatus($status);
    $this->actingAs($actor)->post(projectRoute('teams.projects.archive', $project))->assertStatus($status);
    $this->actingAs($actor)->delete(projectRoute('teams.projects.restore', $project))->assertStatus($status);
})->with([
    'administrateur' => [TeamRole::Admin, true],
    'gestionnaire' => [TeamRole::Manager, false],
    'développeur' => [TeamRole::Developer, false],
]);

test('archiver puis restaurer un projet', function () {
    [$project, $admin] = projectWithRoles();

    $this->actingAs($admin)->post(projectRoute('teams.projects.archive', $project));
    expect($project->fresh()->isArchived())->toBeTrue();

    $this->actingAs($admin)->delete(projectRoute('teams.projects.restore', $project));
    expect($project->fresh()->isArchived())->toBeFalse();
});

test('un projet archivé est en lecture seule', function () {
    [$team, , $manager] = teamWithRoles();
    $project = Project::factory()->archived()->for($team)->create();

    $this->actingAs($manager)->get(projectRoute('teams.projects.show', $project))->assertOk();

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.tickets.store', $project), ['title' => 'Nouveau ticket', 'priority' => 'low'])
        ->assertForbidden();
});

test('les administrateurs et gestionnaires gèrent les étiquettes, pas les développeurs', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.labels.store', $project), ['name' => 'Bogue', 'color' => '#b42318'])
        ->assertSessionHasNoErrors();

    $label = Label::query()->sole();

    $this->actingAs($developer)
        ->post(projectRoute('teams.projects.labels.store', $project), ['name' => 'Autre', 'color' => '#b42318'])
        ->assertForbidden();
    $this->actingAs($developer)
        ->delete(projectRoute('teams.projects.labels.destroy', $project, label: $label))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(projectRoute('teams.projects.labels.update', $project, label: $label), ['name' => 'Défaut', 'color' => '#1f4fc4'])
        ->assertSessionHasNoErrors();
    expect($label->fresh()->name)->toBe('Défaut');

    $this->actingAs($admin)->delete(projectRoute('teams.projects.labels.destroy', $project, label: $label));
    expect(Label::query()->count())->toBe(0);
});

test('une étiquette a un nom unique dans le projet et une couleur valide', function () {
    [$project, , $manager] = projectWithRoles();
    Label::factory()->for($project)->create(['name' => 'Bogue']);

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.labels.store', $project), ['name' => 'Bogue', 'color' => '#b42318'])
        ->assertSessionHasErrors('name');

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.labels.store', $project), ['name' => 'Autre', 'color' => 'rouge'])
        ->assertSessionHasErrors('color');
});

test('une personne extérieure ne voit pas les réglages du projet', function () {
    [$project] = projectWithRoles();

    $this->actingAs(User::factory()->create())
        ->get(projectRoute('teams.projects.settings', $project))
        ->assertNotFound();
});

test('un développeur n’ouvre pas les réglages du projet', function () {
    [$project, , , $developer] = projectWithRoles();

    $this->actingAs($developer)->get(projectRoute('teams.projects.settings', $project))->assertForbidden();
});

test('la page d’équipe liste les projets', function () {
    [$project, , , $developer] = projectWithRoles();

    $this->actingAs($developer)
        ->get(route('teams.show', Team::query()->findOrFail($project->team_id)))
        ->assertInertia(fn ($page) => $page->component('teams/show')->has('projects', 1)->where('projects.0.key', $project->key)->etc());
});
