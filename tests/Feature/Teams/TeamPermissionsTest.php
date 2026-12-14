<?php

use App\Enums\TeamRole;
use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
});

test('un visiteur est renvoyé vers la connexion', function () {
    $team = Team::factory()->create();

    $this->get(route('teams.show', $team))->assertRedirect(route('login'));
});

test('une personne qui crée une équipe en devient administratrice', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('teams.store'), ['name' => 'Équipe Produit'])
        ->assertRedirect(route('teams.show', 'equipe-produit'));

    expect(Team::query()->sole()->roleOf($user))->toBe(TeamRole::Admin);
});

test('on administre au plus 10 équipes', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $user = User::factory()->create();

    foreach (range(1, 10) as $number) {
        $this->actingAs($user)->post(route('teams.store'), ['name' => "Équipe $number"])->assertSessionHasNoErrors();
    }

    $this->actingAs($user)->post(route('teams.store'), ['name' => 'Équipe 11'])->assertSessionHasErrors('name');

    expect(Team::query()->count())->toBe(10);
});

test('être simple membre ne compte pas dans la limite', function () {
    $user = User::factory()->create();

    foreach (range(1, 12) as $ignored) {
        Team::factory()->create()->addMember($user, TeamRole::Developer);
    }

    $this->actingAs($user)->post(route('teams.store'), ['name' => 'Ma propre équipe'])->assertSessionHasNoErrors();
});

test('chaque membre voit son équipe', function () {
    [$team, $admin, $manager, $developer] = teamWithRoles();

    foreach ([$admin, $manager, $developer] as $member) {
        $this->actingAs($member)->get(route('teams.show', $team))->assertOk();
    }
});

test('une personne extérieure ne sait même pas que l’équipe existe', function () {
    [$team] = teamWithRoles();
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get(route('teams.show', $team))->assertNotFound();
    $this->actingAs($outsider)->patch(route('teams.update', $team), ['name' => 'Piratée'])->assertNotFound();
    $this->actingAs($outsider)->delete(route('teams.destroy', $team))->assertNotFound();
});

test('seul l’administrateur gère l’équipe', function (TeamRole $role, bool $allowed) {
    [$team, $admin, $manager, $developer] = teamWithRoles();
    $actor = match ($role) {
        TeamRole::Admin => $admin,
        TeamRole::Manager => $manager,
        TeamRole::Developer => $developer,
    };
    $target = membershipOf($team, $admin);
    $other = $team->memberships()->where('role', TeamRole::Developer)->firstOrFail();
    $invitation = Invitation::factory()->for($team)->create();
    $status = $allowed ? 302 : 403;

    $this->actingAs($actor)->patch(route('teams.update', $team), ['name' => 'Nouveau nom'])->assertStatus($status);
    $this->actingAs($actor)->post(route('teams.invitations.store', $team), ['email' => 'nouveau@example.com', 'role' => 'developer'])->assertStatus($status);
    $this->actingAs($actor)->delete(route('teams.invitations.destroy', [$team, $invitation]))->assertStatus($status);
    $this->actingAs($actor)->patch(route('teams.members.update', [$team, $other]), ['role' => 'manager'])->assertStatus($status);

    if (! $allowed) {
        // Pas d'auto-promotion, et pas d'action sur les autres.
        $this->actingAs($actor)->patch(route('teams.members.update', [$team, membershipOf($team, $actor)]), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($actor)->delete(route('teams.members.destroy', [$team, $target]))->assertForbidden();
        $this->actingAs($actor)->delete(route('teams.destroy', $team))->assertForbidden();
    }
})->with([
    'administrateur' => [TeamRole::Admin, true],
    'gestionnaire' => [TeamRole::Manager, false],
    'développeur' => [TeamRole::Developer, false],
]);

test('un administrateur d’une autre équipe ne peut pas toucher aux membres', function () {
    [$teamA, $adminA] = teamWithRoles();
    [$teamB, $adminB] = teamWithRoles();
    $membershipB = membershipOf($teamB, $adminB);

    // L'identifiant d'un membre de B glissé dans l'adresse de A.
    $this->actingAs($adminA)
        ->delete(route('teams.members.destroy', [$teamA, $membershipB]))
        ->assertNotFound();

    expect($membershipB->fresh())->not->toBeNull();
});

test('une équipe garde toujours au moins un administrateur', function () {
    [$team, $admin] = teamWithRoles();
    $membership = membershipOf($team, $admin);

    $this->actingAs($admin)
        ->patch(route('teams.members.update', [$team, $membership]), ['role' => 'developer'])
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->delete(route('teams.members.destroy', [$team, $membership]))
        ->assertSessionHasErrors('role');

    expect($team->roleOf($admin))->toBe(TeamRole::Admin);
});

test('un membre peut quitter son équipe', function () {
    [$team, , , $developer] = teamWithRoles();

    $this->actingAs($developer)
        ->delete(route('teams.members.destroy', [$team, membershipOf($team, $developer)]))
        ->assertRedirect(route('teams.index'));

    expect($team->roleOf($developer))->toBeNull();
});
