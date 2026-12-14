<?php

namespace App\Support;

use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use Illuminate\Http\Request;

/**
 * Données du menu latéral et de la barre du haut : projets de la personne,
 * projet courant (ou le premier), sprint actif et rôle dans l'équipe.
 */
final class AppNavigation
{
    /** @return array<string, mixed>|null */
    public static function for(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $memberships = Membership::query()
            ->where('user_id', $user->id)
            ->with(['team.projects' => fn ($query) => $query
                ->whereNull('archived_at')
                ->orderBy('name')
                ->withCount(['tickets as open_count' => fn ($tickets) => $tickets
                    ->where('status', '!=', TicketStatus::Done->value)])])
            ->get()
            ->sortBy(fn (Membership $membership) => $membership->team->name)
            ->values();

        $routeTeam = $request->route('team');
        $routeProject = $request->route('project');

        $projects = [];
        $roles = [];
        $firstProject = null;
        /** @var array<int, Project> $byId */
        $byId = [];

        foreach ($memberships as $membership) {
            $roles[$membership->team_id] = $membership->role;

            foreach ($membership->team->projects as $project) {
                $firstProject ??= $project;
                $byId[$project->id] = $project;
                $projects[] = [
                    'id' => $project->id,
                    'key' => $project->key,
                    'name' => $project->name,
                    'team' => $membership->team->slug,
                    'team_name' => $membership->team->name,
                    'open_count' => (int) $project->getAttribute('open_count'),
                ];
            }
        }

        $current = self::currentProject($request, $routeProject, $routeTeam, $byId, $firstProject);

        if (! $current instanceof Project) {
            return [
                'projects' => $projects,
                'current' => $routeTeam instanceof Team ? [
                    'team' => ['slug' => $routeTeam->slug, 'name' => $routeTeam->name],
                    'project' => null,
                    'role' => self::role($roles[$routeTeam->id] ?? null),
                    'can_create' => false,
                    'members' => [],
                ] : null,
                'sprint' => null,
            ];
        }

        $membership = $memberships->firstWhere('team_id', $current->team_id);
        $team = $membership instanceof Membership
            ? $membership->team
            : ($routeTeam instanceof Team ? $routeTeam : null);
        $role = $roles[$current->team_id] ?? null;

        $sprint = Sprint::query()
            ->where('project_id', $current->id)
            ->whereNotNull('started_at')
            ->whereNull('completed_at')
            ->withCount([
                'tickets',
                'tickets as done_count' => fn ($query) => $query
                    ->where('status', TicketStatus::Done->value),
            ])
            ->first();

        $members = Membership::query()
            ->where('team_id', $current->team_id)
            ->with('user:id,name')
            ->orderBy('id')
            ->limit(3)
            ->get()
            ->map(fn (Membership $membership) => [
                'id' => $membership->user->id,
                'name' => $membership->user->name,
            ])
            ->all();

        return [
            'projects' => $projects,
            'current' => [
                'team' => [
                    'slug' => $team?->slug,
                    'name' => $team?->name,
                ],
                'project' => ['key' => $current->key, 'name' => $current->name],
                'role' => self::role($role),
                'can_create' => ! $current->isArchived()
                    && in_array($role, [TeamRole::Admin, TeamRole::Manager], true),
                'members' => $members,
            ],
            'sprint' => $sprint === null ? null : [
                'name' => $sprint->name,
                'days_left' => max(0, (int) ceil(
                    now()->startOfDay()->diffInDays($sprint->ends_on->copy()->startOfDay(), false),
                )),
                'done' => (int) $sprint->getAttribute('done_count'),
                'total' => (int) $sprint->tickets_count,
            ],
        ];
    }

    /**
     * Le projet choisi reste le projet courant sur les pages qui n'en ont pas
     * dans l'URL (Projets, Membres, Rôles) : on le garde en session.
     *
     * @param  array<int, Project>  $byId
     */
    private static function currentProject(Request $request, mixed $routeProject, mixed $routeTeam, array $byId, ?Project $first): ?Project
    {
        $session = $request->hasSession() ? $request->session() : null;

        if ($routeProject instanceof Project && $routeTeam instanceof Team) {
            $session?->put('nav.project_id', $routeProject->id);

            return $routeProject;
        }

        $remembered = $session?->get('nav.project_id');
        $candidate = is_int($remembered) ? ($byId[$remembered] ?? null) : null;

        if ($routeTeam instanceof Team && $candidate?->team_id !== $routeTeam->id) {
            $inTeam = collect($byId)->first(fn (Project $project) => $project->team_id === $routeTeam->id);

            return $inTeam ?? $candidate ?? $first;
        }

        return $candidate ?? $first;
    }

    /** @return array{value: string, label: string}|null */
    private static function role(?TeamRole $role): ?array
    {
        return $role === null ? null : ['value' => $role->value, 'label' => $role->label()];
    }
}
