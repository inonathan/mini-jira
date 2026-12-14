<?php

use App\Enums\TicketStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;

test('la liste des projets ne montre que ceux des équipes de la personne, avec leur avancement', function () {
    [$project, $admin, , $developer] = projectWithRoles();
    Ticket::factory()->for($project)->count(2)->create();
    Ticket::factory()->for($project)->create(['status' => TicketStatus::Done]);
    Project::factory()->create(['name' => 'Projet d’une autre équipe']);

    $this->actingAs($developer)->get(route('projects.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('projects/index')
            ->has('projects', 1)
            ->where('projects.0.key', $project->key)
            ->where('projects.0.tickets_count', 3)
            ->where('projects.0.done_count', 1)
            ->where('projects.0.can_manage', false)
            ->has('admin_teams', 0));

    $this->actingAs($admin)->get(route('projects.index'))
        ->assertInertia(fn ($page) => $page
            ->where('projects.0.can_manage', true)
            ->has('admin_teams', 1));
});

test('les projets archivés passent après les projets actifs', function () {
    [$project, $admin] = projectWithRoles();
    $project->update(['name' => 'Alpha', 'archived_at' => now()]);
    Project::factory()->for(Team::query()->findOrFail($project->team_id))->create(['name' => 'Zeta']);

    $this->actingAs($admin)->get(route('projects.index'))
        ->assertInertia(fn ($page) => $page
            ->where('projects.0.name', 'Zeta')
            ->where('projects.1.archived', true));
});

test('la page des étiquettes compte les tickets de chaque étiquette', function () {
    [$project, $admin] = projectWithRoles();
    $label = Label::factory()->for($project)->create();
    Ticket::factory()->for($project)->count(2)->create()->each(fn (Ticket $ticket) => $ticket->labels()->attach($label));

    $this->actingAs($admin)->get(projectRoute('teams.projects.settings', $project))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('labels.0.tickets_count', 2));
});
