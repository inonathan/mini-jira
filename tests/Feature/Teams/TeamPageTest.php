<?php

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;

test('la page d’équipe liste ses projets avec leur avancement et le rôle de la personne', function () {
    [$project, $admin] = projectWithRoles();
    $team = Team::query()->findOrFail($project->team_id);
    Ticket::factory()->for($project)->count(2)->create();
    Ticket::factory()->for($project)->create(['status' => TicketStatus::Done]);
    Project::factory()->create(['name' => 'Projet d’une autre équipe']);

    $this->actingAs($admin)->get(route('teams.show', $team))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('teams/show')
            ->where('team.slug', $team->slug)
            ->where('role', 'Administrateur')
            ->has('projects', 1)
            ->where('projects.0.key', $project->key)
            ->where('projects.0.tickets_count', 3)
            ->where('projects.0.done_count', 1)
            ->where('can.manage', true));
});

test('seul un administrateur voit la gestion des projets sur la page d’équipe', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $team = Team::query()->findOrFail($project->team_id);

    foreach ([$manager, $developer] as $member) {
        $this->actingAs($member)->get(route('teams.show', $team))
            ->assertInertia(fn ($page) => $page->where('can.manage', false));
    }
});

test('les projets archivés passent après les projets actifs sur la page d’équipe', function () {
    [$project, $admin] = projectWithRoles();
    $team = Team::query()->findOrFail($project->team_id);
    $project->update(['name' => 'Alpha', 'archived_at' => now()]);
    Project::factory()->for($team)->create(['name' => 'Zeta']);

    $this->actingAs($admin)->get(route('teams.show', $team))
        ->assertInertia(fn ($page) => $page
            ->where('projects.0.name', 'Zeta')
            ->where('projects.1.archived', true));
});

test('la page des membres reste réservée aux membres de l’équipe', function () {
    $team = Team::factory()->create();

    $this->get(route('teams.members.index', $team))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('teams.members.index', $team))->assertNotFound();
});
