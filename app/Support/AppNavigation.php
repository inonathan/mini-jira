<?php

namespace App\Support;

use App\Enums\TeamRole;
use App\Enums\TicketStatus;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Données du menu latéral et de la barre du haut : projets de la personne,
 * projet courant (celui que la personne a choisi), sprint actif et rôle dans l'équipe.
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
        /** @var array<int, Project> $byId */
        $byId = [];

        foreach ($memberships as $membership) {
            $roles[$membership->team_id] = $membership->role;

            foreach ($membership->team->projects as $project) {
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

        $contextTeam = self::contextTeam($request, $routeTeam, $memberships);
        $current = self::currentProject($request, $routeProject, $contextTeam, $byId);

        if (! $current instanceof Project) {
            return [
                'projects' => $projects,
                'current' => $contextTeam instanceof Team ? [
                    'team' => ['slug' => $contextTeam->slug, 'name' => $contextTeam->name],
                    'project' => null,
                    'role' => self::role($roles[$contextTeam->id] ?? null),
                    'can_create' => false,
                    'members' => [],
                ] : null,
                'sprint' => null,
            ];
        }

        $membership = $memberships->firstWhere('team_id', $current->team_id);
        $team = $membership instanceof Membership
            ? $membership->team
            : ($contextTeam instanceof Team ? $contextTeam : null);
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
     * L'équipe où se trouve la personne : celle de l'adresse, sinon la dernière ouverte (session).
     * Ainsi le Profil, qui n'a pas d'équipe dans son adresse, garde l'équipe où elle était.
     *
     * @param  Collection<int, Membership>  $memberships
     */
    private static function contextTeam(Request $request, mixed $routeTeam, Collection $memberships): ?Team
    {
        $session = $request->hasSession() ? $request->session() : null;

        if ($routeTeam instanceof Team) {
            if ($memberships->contains('team_id', $routeTeam->id)) {
                $session?->put('nav.team_id', $routeTeam->id);
            }

            return $routeTeam;
        }

        $remembered = $session?->get('nav.team_id');
        $membership = is_int($remembered) ? $memberships->firstWhere('team_id', $remembered) : null;

        return $membership instanceof Membership ? $membership->team : null;
    }

    /**
     * Le projet courant ne change jamais sans que la personne l'ait choisi :
     * 1. celui de l'URL ;
     * 2. sinon celui que portent les liens du menu (?project=CLÉ) ;
     * 3. sinon celui qu'elle a ouvert en dernier (session), s'il est dans l'équipe de la page.
     * Aucun projet n'est jamais choisi à sa place : sans choix, le menu n'en montre pas.
     *
     * @param  array<int, Project>  $byId
     */
    private static function currentProject(Request $request, mixed $routeProject, mixed $routeTeam, array $byId): ?Project
    {
        $session = $request->hasSession() ? $request->session() : null;

        if ($routeProject instanceof Project && $routeTeam instanceof Team) {
            $session?->put('nav.project_id', $routeProject->id);

            return $routeProject;
        }

        $asked = $request->query('project');

        if ($routeTeam instanceof Team && is_string($asked) && $asked !== '') {
            $fromLink = collect($byId)->first(fn (Project $project) => $project->team_id === $routeTeam->id
                && strcasecmp($project->key, $asked) === 0);

            if ($fromLink instanceof Project) {
                $session?->put('nav.project_id', $fromLink->id);

                return $fromLink;
            }
        }

        $remembered = $session?->get('nav.project_id');
        $candidate = is_int($remembered) ? ($byId[$remembered] ?? null) : null;

        if ($routeTeam instanceof Team && $candidate?->team_id !== $routeTeam->id) {
            return null;
        }

        return $candidate;
    }

    /** @return array{value: string, label: string}|null */
    private static function role(?TeamRole $role): ?array
    {
        return $role === null ? null : ['value' => $role->value, 'label' => $role->label()];
    }
}
