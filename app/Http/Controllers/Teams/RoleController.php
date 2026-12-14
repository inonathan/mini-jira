<?php

namespace App\Http\Controllers\Teams;

use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Team;
use App\Support\RoleMatrix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /** Lecture seule : les trois rôles, qui les porte dans l'équipe, et ce que chacun peut faire. */
    public function show(Request $request, Team $team): Response
    {
        Gate::authorize('view', $team);

        $memberships = $team->memberships()->with('user:id,name')->get();

        return Inertia::render('teams/roles', [
            'team' => $team->only('name', 'slug'),
            'my_role' => $team->roleOf($request->user())?->value,
            'roles' => array_map(fn (TeamRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
                'members' => $memberships
                    ->filter(fn (Membership $membership) => $membership->role === $role)
                    ->map(fn (Membership $membership) => ['id' => $membership->user_id, 'name' => $membership->user->name])
                    ->sortBy('name')
                    ->values(),
            ], TeamRole::cases()),
            'permissions' => array_map(fn (array $permission) => [
                'key' => $permission['key'],
                'label' => $permission['label'],
                'hint' => $permission['hint'],
                'roles' => array_map(fn (TeamRole $role) => $role->value, $permission['roles']),
            ], RoleMatrix::permissions()),
        ]);
    }
}
