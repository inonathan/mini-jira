<?php

use App\Enums\TeamRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;

test('les numéros de ticket suivent chaque projet', function () {
    [$project, , $manager] = projectWithRoles();
    $other = Project::factory()->create(['team_id' => $project->team_id]);
    $payload = ['title' => 'Corriger la connexion', 'priority' => 'high'];

    $this->actingAs($manager)->post(projectRoute('teams.projects.tickets.store', $project), $payload)->assertSessionHasNoErrors();
    $this->actingAs($manager)->post(projectRoute('teams.projects.tickets.store', $project), $payload);
    $this->actingAs($manager)->post(projectRoute('teams.projects.tickets.store', $other), $payload);

    expect($project->tickets()->orderBy('number')->pluck('number')->all())->toBe([1, 2])
        ->and($other->tickets()->pluck('number')->all())->toBe([1]);
});

test('un développeur ne crée pas de ticket, un gestionnaire oui', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $payload = ['title' => 'Corriger la connexion', 'priority' => 'low'];

    $this->actingAs($developer)->post(projectRoute('teams.projects.tickets.store', $project), $payload)->assertForbidden();
    $this->actingAs($developer)->get(projectRoute('teams.projects.tickets.create', $project))->assertForbidden();

    $this->actingAs($manager)->post(projectRoute('teams.projects.tickets.store', $project), $payload)->assertRedirect();
    expect($project->tickets()->count())->toBe(1);
});

test('un ticket créé garde son auteur, ses étiquettes et son assigné', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $label = Label::factory()->for($project)->create();

    $this->actingAs($manager)->post(projectRoute('teams.projects.tickets.store', $project), [
        'title' => 'Ajouter la recherche',
        'description' => 'Détails',
        'priority' => 'urgent',
        'points' => 5,
        'assignee_id' => $developer->id,
        'label_ids' => [$label->id],
    ])->assertSessionHasNoErrors();

    $ticket = Ticket::query()->sole();

    expect($ticket->reporter_id)->toBe($manager->id)
        ->and($ticket->assignee_id)->toBe($developer->id)
        ->and($ticket->status)->toBe(TicketStatus::Todo)
        ->and($ticket->priority)->toBe(TicketPriority::Urgent)
        ->and($ticket->points)->toBe(5)
        ->and($ticket->labels()->pluck('labels.id')->all())->toBe([$label->id])
        ->and($ticket->events()->orderBy('id')->pluck('type')->all())->toBe(['created', 'assignee']);
});

test('la création refuse les valeurs invalides', function (array $overrides, string $field) {
    [$project, , $manager] = projectWithRoles();

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.tickets.store', $project), [...['title' => 'Un titre', 'priority' => 'low'], ...$overrides])
        ->assertSessionHasErrors($field);
})->with([
    'titre vide' => [['title' => ''], 'title'],
    'priorité inconnue' => [['priority' => 'critique'], 'priority'],
    'points hors échelle' => [['points' => 4], 'points'],
]);

test('l’assigné doit faire partie de l’équipe', function () {
    [$project, , $manager] = projectWithRoles();
    $outsider = User::factory()->create();

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.tickets.store', $project), ['title' => 'Un titre', 'priority' => 'low', 'assignee_id' => $outsider->id])
        ->assertSessionHasErrors('assignee_id');
});

test('les étiquettes doivent venir du même projet', function () {
    [$project, , $manager] = projectWithRoles();
    $foreign = Label::factory()->create();

    $this->actingAs($manager)
        ->post(projectRoute('teams.projects.tickets.store', $project), ['title' => 'Un titre', 'priority' => 'low', 'label_ids' => [$foreign->id]])
        ->assertSessionHasErrors('label_ids.0');
});

test('qui peut faire quoi sur un ticket', function (TeamRole $role, bool $edit, bool $assign, bool $delete) {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $actor = match ($role) {
        TeamRole::Admin => $admin,
        TeamRole::Manager => $manager,
        TeamRole::Developer => $developer,
    };
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'assignee_id' => $developer->id]);
    $code = fn (bool $allowed): int => $allowed ? 302 : 403;

    $this->actingAs($actor)
        ->patch(projectRoute('teams.projects.tickets.update', $project, $ticket), ['title' => 'Nouveau titre', 'priority' => 'high'])
        ->assertStatus($code($edit));
    $this->actingAs($actor)
        ->patch(projectRoute('teams.projects.tickets.status', $project, $ticket), ['status' => 'in_review'])
        ->assertStatus(302);
    $this->actingAs($actor)
        ->patch(projectRoute('teams.projects.tickets.assignee', $project, $ticket), ['assignee_id' => $manager->id])
        ->assertStatus($code($assign));
    $this->actingAs($actor)
        ->delete(projectRoute('teams.projects.tickets.destroy', $project, $ticket))
        ->assertStatus($code($delete));
})->with([
    'administrateur' => [TeamRole::Admin, true, true, true],
    'gestionnaire' => [TeamRole::Manager, true, true, false],
    'développeur' => [TeamRole::Developer, true, false, false],
]);

test('un ticket ne passe « En cours » que s’il est assigné', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $status = projectRoute('teams.projects.tickets.status', $project, $ticket);

    $this->actingAs($developer)->patch($status, ['status' => 'in_progress'])->assertSessionHasErrors('status');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Todo);

    $this->actingAs($manager)->patch(projectRoute('teams.projects.tickets.assignee', $project, $ticket), ['assignee_id' => $developer->id]);
    $this->actingAs($developer)->patch($status, ['status' => 'in_progress'])->assertSessionHasNoErrors();
    expect($ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

test('on ne retire pas l’assigné d’un ticket « En cours »', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create([
        'number' => 1, 'status' => TicketStatus::InProgress, 'assignee_id' => $developer->id,
    ]);

    $this->actingAs($manager)
        ->patch(projectRoute('teams.projects.tickets.assignee', $project, $ticket), ['assignee_id' => null])
        ->assertSessionHasErrors('assignee_id');

    expect($ticket->fresh()->assignee_id)->toBe($developer->id);
});

test('on peut retirer l’assigné d’un ticket à faire', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'assignee_id' => $developer->id]);

    $this->actingAs($manager)
        ->patch(projectRoute('teams.projects.tickets.assignee', $project, $ticket), ['assignee_id' => null])
        ->assertSessionHasNoErrors();

    expect($ticket->fresh()->assignee_id)->toBeNull();
});

test('l’historique garde chaque changement', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $label = Label::factory()->for($project)->create(['name' => 'Bogue']);
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'priority' => TicketPriority::Low]);

    $this->actingAs($manager)->patch(projectRoute('teams.projects.tickets.assignee', $project, $ticket), ['assignee_id' => $developer->id]);
    $this->actingAs($developer)->patch(projectRoute('teams.projects.tickets.status', $project, $ticket), ['status' => 'in_progress']);
    $this->actingAs($developer)->patch(projectRoute('teams.projects.tickets.update', $project, $ticket), [
        'title' => $ticket->title, 'priority' => 'urgent', 'label_ids' => [$label->id],
    ]);

    $events = $ticket->events()->orderBy('id')->get();

    expect($events->pluck('type')->all())->toBe(['assignee', 'status', 'priority', 'labels'])
        ->and($events[1]->old_value)->toBe('todo')
        ->and($events[1]->new_value)->toBe('in_progress')
        ->and($events[2]->new_value)->toBe('urgent')
        ->and($events[3]->new_value)->toBe('Bogue')
        ->and($events->pluck('user_id')->all())->toBe([$manager->id, $developer->id, $developer->id, $developer->id]);
});

test('modifier sans rien changer n’ajoute rien à l’historique', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'priority' => TicketPriority::High]);

    $this->actingAs($developer)->patch(projectRoute('teams.projects.tickets.update', $project, $ticket), [
        'title' => 'Nouveau titre', 'priority' => 'high',
    ]);

    expect($ticket->events()->count())->toBe(0)
        ->and($ticket->fresh()->title)->toBe('Nouveau titre');
});

test('la page d’un ticket affiche l’historique et les droits du rôle', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 7]);
    $this->actingAs($manager)->patch(projectRoute('teams.projects.tickets.assignee', $project, $ticket), ['assignee_id' => $developer->id]);

    $this->actingAs($developer)
        ->get(projectRoute('teams.projects.tickets.show', $project, $ticket))
        ->assertInertia(fn ($page) => $page
            ->component('tickets/show')
            ->where('ticket.key', $project->key.'-7')
            ->has('history', 1)
            ->where('can.update', true)
            ->where('can.assign', false)
            ->where('can.delete', false)
            ->etc());
});

test('un ticket d’un autre projet ou d’une autre équipe est introuvable', function () {
    [$project, , $manager] = projectWithRoles();
    $sameTeamOtherProject = Project::factory()->create(['team_id' => $project->team_id]);
    $ticket = Ticket::factory()->for($sameTeamOtherProject)->create(['number' => 1]);

    $this->actingAs($manager)->get(projectRoute('teams.projects.tickets.show', $project, $ticket))->assertNotFound();

    [$foreignProject] = projectWithRoles();
    $foreignTicket = Ticket::factory()->for($foreignProject)->create(['number' => 1]);

    $this->actingAs($manager)->get(projectRoute('teams.projects.tickets.show', $foreignProject, $foreignTicket))->assertNotFound();
});
