<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\CreateTeam;
use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\DeleteTeamRequest;
use App\Http\Requests\Teams\StoreTeamRequest;
use App\Http\Requests\Teams\UpdateTeamRequest;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $memberships = $request->user()->memberships()
            ->with(['team' => fn ($query) => $query->withCount('memberships')])
            ->get()
            ->sortBy(fn (Membership $membership) => $membership->team->name);

        return Inertia::render('teams/index', [
            'teams' => $memberships->map(fn (Membership $membership) => [
                'name' => $membership->team->name,
                'slug' => $membership->team->slug,
                'role' => $membership->role->label(),
                'members_count' => $membership->team->getAttribute('memberships_count'),
            ])->values(),
        ]);
    }

    public function store(StoreTeamRequest $request, CreateTeam $createTeam): RedirectResponse
    {
        $team = $createTeam->handle($request->user(), $request->string('name')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Équipe créée.']);

        return to_route('teams.show', $team);
    }

    /** Le « dossier » de l'équipe : ses projets, d'où l'on choisit celui dans lequel travailler. */
    public function show(Request $request, Team $team): Response
    {
        Gate::authorize('view', $team);

        $membership = $team->memberships()->where('user_id', $request->user()->id)->first();
        $isAdmin = $membership?->role === TeamRole::Admin;

        return Inertia::render('teams/show', [
            'team' => $team->only('name', 'slug'),
            'role' => $membership?->role->label(),
            'members_count' => $team->memberships()->count(),
            'projects' => $team->projects()
                ->withCount([
                    'tickets',
                    'tickets as done_count' => fn ($tickets) => $tickets->where('status', TicketStatus::Done->value),
                ])
                ->orderByRaw('archived_at is not null')
                ->orderBy('name')
                ->get()
                ->map(fn (Project $project) => [
                    'key' => $project->key,
                    'name' => $project->name,
                    'archived' => $project->isArchived(),
                    'tickets_count' => (int) $project->getAttribute('tickets_count'),
                    'done_count' => (int) $project->getAttribute('done_count'),
                ])
                ->values(),
            'can' => ['manage' => $isAdmin],
        ]);
    }

    public function members(Request $request, Team $team): Response
    {
        Gate::authorize('view', $team);

        $canManage = Gate::allows('manageMembers', $team);
        $memberships = $team->memberships()->with('user')->orderBy('id')->get();
        $adminCount = $memberships->where('role', TeamRole::Admin)->count();

        return Inertia::render('teams/members', [
            'team' => $team->only('name', 'slug'),
            'members' => $memberships
                ->map(fn (Membership $membership) => [
                    'id' => $membership->id,
                    'user_id' => $membership->user_id,
                    'name' => $membership->user->name,
                    'email' => $membership->user->email,
                    'role' => $membership->role->value,
                    'role_label' => $membership->role->label(),
                    'last_admin' => $membership->role === TeamRole::Admin && $adminCount === 1,
                ]),
            'invitations' => $canManage
                ? $team->invitations()->whereNull('accepted_at')->latest()->get()
                    ->map(fn (Invitation $invitation) => [
                        'id' => $invitation->id,
                        'email' => $invitation->email,
                        'role' => $invitation->role->value,
                        'role_label' => $invitation->role->label(),
                        'expires_at' => $invitation->expires_at->translatedFormat('j F Y'),
                        'expires_in' => $invitation->expires_at->diffForHumans(['parts' => 1]),
                        'expired' => ! $invitation->isPending(),
                    ])
                : [],
            'projects' => $team->projects()->withCount('tickets')->orderByRaw('archived_at is not null')->orderBy('name')->get()
                ->map(fn (Project $project) => [
                    'key' => $project->key,
                    'name' => $project->name,
                    'archived' => $project->isArchived(),
                    'tickets_count' => $project->getAttribute('tickets_count'),
                ]),
            'roles' => TeamRole::options(),
            'can' => [
                'manage' => $canManage,
            ],
        ]);
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $team->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Équipe renommée.']);

        return back();
    }

    public function destroy(DeleteTeamRequest $request, Team $team): RedirectResponse
    {
        $team->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Équipe supprimée.']);

        return to_route('teams.index');
    }
}
