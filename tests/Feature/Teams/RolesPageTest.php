<?php

use App\Enums\TeamRole;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Support\RoleMatrix;
use Illuminate\Support\Facades\Gate;

test('la matrice affichée sur la page des rôles suit exactement les politiques', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $team = Team::query()->findOrFail($project->team_id);
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    $can = fn (User $user, string $ability, mixed $arguments) => Gate::forUser($user)->allows($ability, $arguments);

    $checks = [
        'view' => fn (User $user) => $can($user, 'view', $ticket),
        'create' => fn (User $user) => $can($user, 'create', [Ticket::class, $project]),
        'update' => fn (User $user) => $can($user, 'update', $ticket),
        'assign' => fn (User $user) => $can($user, 'assign', $ticket),
        'status' => fn (User $user) => $can($user, 'changeStatus', $ticket),
        'delete' => fn (User $user) => $can($user, 'delete', $ticket),
        'comment' => fn (User $user) => $can($user, 'interact', $ticket),
        'sprints' => fn (User $user) => $can($user, 'manageSprints', $project)
            && $can($user, 'manageLabels', $project)
            && $can($user, 'planSprint', $ticket),
        'projects' => fn (User $user) => $can($user, 'create', [Project::class, $team])
            && $can($user, 'update', $project)
            && $can($user, 'update', $team),
        'members' => fn (User $user) => $can($user, 'manageMembers', $team) && $can($user, 'invite', $team),
    ];

    $permissions = RoleMatrix::permissions();

    expect(array_column($permissions, 'key'))->toEqualCanonicalizing(array_keys($checks));

    $people = [[TeamRole::Admin, $admin], [TeamRole::Manager, $manager], [TeamRole::Developer, $developer]];

    foreach ($permissions as $permission) {
        foreach ($people as [$role, $user]) {
            expect($checks[$permission['key']]($user))
                ->toBe(in_array($role, $permission['roles'], true), "{$permission['key']} pour {$role->value}");
        }
    }
});

test('la page des rôles montre qui porte quel rôle et le rôle de la personne', function () {
    [$team, $admin, $manager] = teamWithRoles();

    $this->actingAs($manager)->get(route('teams.roles', $team))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('teams/roles')
            ->where('my_role', 'manager')
            ->has('roles', 3)
            ->where('roles.0.value', 'admin')
            ->where('roles.0.members.0.id', $admin->id)
            ->has('permissions', count(RoleMatrix::permissions())));
});

test('une personne extérieure ne voit pas la page des rôles', function () {
    $team = Team::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('teams.roles', $team))->assertNotFound();
});

test('la page des membres signale le dernier administrateur et les invitations expirées', function () {
    [$team, $admin, , $developer] = teamWithRoles();
    Invitation::factory()->for($team)->create(['expires_at' => now()->subDay()]);
    Invitation::factory()->for($team)->create();

    $this->actingAs($admin)->get(route('teams.members.index', $team))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('teams/members')
            ->where('members.0.last_admin', true)
            ->where('members.2.last_admin', false)
            ->where('invitations', fn ($invitations) => collect($invitations)->pluck('expired')->sort()->values()->all() === [false, true]));

    $this->actingAs($developer)->get(route('teams.members.index', $team))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('invitations', []));
});
