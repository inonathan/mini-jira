<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CommentNotification;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketStatusChangedNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

test('par défaut, tout est activé sauf le changement de statut', function () {
    $user = User::factory()->create();

    expect($user->notificationChoices())->toBe([
        'assigned' => true,
        'mentioned' => true,
        'commented' => true,
        'status_changed' => false,
    ]);
});

test('une case décochée désactive le courriel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('notifications.update'), ['assigned' => '1', 'status_changed' => '1'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->notificationChoices())->toBe([
        'assigned' => true,
        'mentioned' => false,
        'commented' => false,
        'status_changed' => true,
    ]);
});

test('la page du profil renvoie les choix, les équipes et les tickets assignés', function () {
    [$project, , , $developer] = projectWithRoles();
    Ticket::factory()->for($project)->create(['assignee_id' => $developer->id]);

    $this->actingAs($developer)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/profile')
            ->where('notifications.assigned', true)
            ->where('notifications.status_changed', false)
            ->has('teams', 1)
            ->where('teams.0.role_label', TeamRole::Developer->label())
            ->where('assigned_count', 1));
});

test('le courriel d’assignation respecte le choix de la personne', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $url = projectRoute('teams.projects.tickets.assignee', $project, $ticket);

    $developer->forceFill(['notification_preferences' => ['assigned' => false]])->save();
    $this->actingAs($manager)->patch($url, ['assignee_id' => $developer->id]);
    Notification::assertNotSentTo($developer, TicketAssignedNotification::class);

    $developer->forceFill(['notification_preferences' => ['assigned' => true]])->save();
    $this->actingAs($manager)->patch($url, ['assignee_id' => null]);
    $this->actingAs($manager)->patch($url, ['assignee_id' => $developer->id]);
    Notification::assertSentTo($developer, TicketAssignedNotification::class);
});

test('le courriel de commentaire respecte le choix de la personne', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'assignee_id' => $developer->id]);
    $url = projectRoute('teams.projects.tickets.comments.store', $project, $ticket);

    $developer->forceFill(['notification_preferences' => ['commented' => false]])->save();
    $this->actingAs($manager)->post($url, ['body' => 'Un point à regarder.']);
    Notification::assertNotSentTo($developer, CommentNotification::class);

    $developer->forceFill(['notification_preferences' => null])->save();
    $this->actingAs($manager)->post($url, ['body' => 'Un autre point.']);
    Notification::assertSentTo($developer, CommentNotification::class);
});

test('la personne qui a créé le ticket est prévenue du changement de statut si elle le demande', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'reporter_id' => $developer->id]);
    $url = projectRoute('teams.projects.tickets.status', $project, $ticket);

    // Désactivé par défaut.
    $this->actingAs($manager)->patch($url, ['status' => 'done']);
    Notification::assertNotSentTo($developer, TicketStatusChangedNotification::class);

    $developer->forceFill(['notification_preferences' => ['status_changed' => true]])->save();
    $this->actingAs($manager)->patch($url, ['status' => 'todo']);
    Notification::assertSentTo($developer, TicketStatusChangedNotification::class);
});

test('on n’est pas prévenu d’un changement de statut que l’on fait soi-même, ni après avoir quitté l’équipe', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'reporter_id' => $developer->id]);
    $url = projectRoute('teams.projects.tickets.status', $project, $ticket);
    $developer->forceFill(['notification_preferences' => ['status_changed' => true]])->save();

    $this->actingAs($developer)->patch($url, ['status' => 'done']);
    Notification::assertNothingSent();

    Team::query()->findOrFail($project->team_id)->memberships()->where('user_id', $developer->id)->delete();
    $this->actingAs($manager)->patch($url, ['status' => 'todo']);
    Notification::assertNothingSent();
});

test('l’inscription peut créer une équipe dont la personne devient administratrice', function () {
    $this->post(route('register.store'), [
        'name' => 'Camille Roy',
        'email' => 'camille@example.com',
        'password' => 'Mot-de-passe-42!x',
        'password_confirmation' => 'Mot-de-passe-42!x',
        'team_name' => 'Équipe Produit',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'camille@example.com')->firstOrFail();
    $team = Team::query()->sole();

    expect($team->name)->toBe('Équipe Produit')
        ->and($team->roleOf($user))->toBe(TeamRole::Admin);
});

test('l’inscription sans nom d’équipe ne crée pas d’équipe', function () {
    $this->post(route('register.store'), [
        'name' => 'Camille Roy',
        'email' => 'camille@example.com',
        'password' => 'Mot-de-passe-42!x',
        'password_confirmation' => 'Mot-de-passe-42!x',
    ])->assertSessionHasNoErrors();

    expect(Team::query()->count())->toBe(0);
});
