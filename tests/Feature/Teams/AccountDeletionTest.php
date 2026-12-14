<?php

use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;

test('le dernier administrateur doit d’abord nommer un remplaçant', function () {
    [$team, $admin] = teamWithRoles();

    $this->actingAs($admin)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('account');

    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->trashed())->toBeFalse()
        ->and($team->roleOf($admin))->toBe(TeamRole::Admin);
});

test('la suppression efface les données personnelles et ferme l’accès', function () {
    [$team, , , $developer] = teamWithRoles();
    $email = $developer->email;

    $this->actingAs($developer)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'));

    $this->assertGuest();
    $this->assertSoftDeleted($developer);
    expect($developer->fresh()->email)->not->toBe($email)
        ->and($team->roleOf($developer))->toBeNull();

    $this->post(route('login.store'), ['email' => $email, 'password' => 'password']);
    $this->assertGuest();
});

test('une équipe sans autre membre disparaît avec le compte', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->addMember($user, TeamRole::Admin);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertModelMissing($team);
});

test('les tickets assignés redeviennent libres et ceux de l’auteur restent', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $started = Ticket::factory()->for($project)->create(['number' => 1, 'status' => TicketStatus::InProgress, 'assignee_id' => $developer->id]);
    $inReview = Ticket::factory()->for($project)->create(['number' => 2, 'status' => TicketStatus::InReview, 'assignee_id' => $developer->id]);
    $written = Ticket::factory()->for($project)->create(['number' => 3, 'reporter_id' => $developer->id]);

    $this->actingAs($developer)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect($started->fresh()->assignee_id)->toBeNull()
        ->and($started->fresh()->status)->toBe(TicketStatus::Todo)
        ->and($inReview->fresh()->assignee_id)->toBeNull()
        ->and($inReview->fresh()->status)->toBe(TicketStatus::InReview)
        ->and($written->fresh()->reporter_id)->toBe($developer->id)
        ->and(Ticket::query()->with('reporter')->find($written->id)->reporter->name)->toBe('Utilisateur supprimé');
});
