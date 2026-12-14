<?php

namespace App\Http\Controllers\Projects;

use App\Enums\TeamRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ArchiveProjectRequest;
use App\Http\Requests\Projects\ListTicketsRequest;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Label;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Support\TicketSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    private const PER_PAGE = 25;

    /** Tous les projets des équipes de la personne, avec leur avancement. */
    public function index(Request $request): Response
    {
        $roles = $request->user()->memberships()->with('team:id,name,slug')->get();
        $roleByTeam = $roles->mapWithKeys(fn (Membership $membership) => [$membership->team_id => $membership->role]);

        $projects = Project::query()
            ->whereIn('team_id', $roleByTeam->keys())
            ->with('team:id,name,slug')
            ->withCount([
                'tickets',
                'tickets as done_count' => fn ($tickets) => $tickets->where('status', TicketStatus::Done->value),
            ])
            ->orderByRaw('archived_at is not null')
            ->orderBy('name')
            ->get();

        return Inertia::render('projects/index', [
            'projects' => $projects->map(fn (Project $project) => [
                'key' => $project->key,
                'name' => $project->name,
                'team' => $project->team->slug,
                'team_name' => $project->team->name,
                'archived' => $project->isArchived(),
                'tickets_count' => (int) $project->getAttribute('tickets_count'),
                'done_count' => (int) $project->getAttribute('done_count'),
                'can_manage' => $roleByTeam->get($project->team_id) === TeamRole::Admin,
            ])->values(),
            'admin_teams' => $roles
                ->filter(fn (Membership $membership) => $membership->role === TeamRole::Admin)
                ->map(fn (Membership $membership) => $membership->team->only('slug', 'name'))
                ->sortBy('name')
                ->values(),
        ]);
    }

    public function store(StoreProjectRequest $request, Team $team): RedirectResponse
    {
        $project = $team->projects()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet créé.']);

        return to_route('teams.projects.show', [$team, $project]);
    }

    /** Vue liste avec filtres. */
    public function show(ListTicketsRequest $request, Team $team, Project $project): Response
    {
        $filters = $request->safe()->only(['status', 'priority', 'assignee', 'label', 'sprint', 'q']);

        $query = $project->tickets()
            ->with(['assignee:id,name', 'sprint:id,name', 'labels:id,name,color'])
            ->withCount(['comments', 'attachments']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['assignee'])) {
            match ($filters['assignee']) {
                'none' => $query->whereNull('assignee_id'),
                'me' => $query->where('assignee_id', $request->user()->id),
                default => $query->where('assignee_id', (int) $filters['assignee']),
            };
        }

        if (! empty($filters['sprint'])) {
            if ($filters['sprint'] === 'none') {
                $query->whereNull('sprint_id');
            } else {
                $query->where('sprint_id', (int) $filters['sprint']);
            }
        }

        if (! empty($filters['label'])) {
            $query->whereHas('labels', fn ($labels) => $labels->where('labels.id', $filters['label']));
        }

        if (! empty($filters['q'])) {
            TicketSearch::apply($query, $filters['q']);
        }

        $page = $query->orderByDesc('number')->paginate(self::PER_PAGE)->withQueryString();

        return Inertia::render('projects/show', [
            'team' => $team->only('name', 'slug'),
            'project' => $this->projectData($project),
            'tickets' => [
                'data' => $page->getCollection()->map(fn (Ticket $ticket) => [
                    'number' => $ticket->number,
                    'key' => "{$project->key}-{$ticket->number}",
                    'title' => $ticket->title,
                    'status' => $ticket->status->value,
                    'status_label' => $ticket->status->label(),
                    'priority' => $ticket->priority->value,
                    'priority_label' => $ticket->priority->label(),
                    'points' => $ticket->points,
                    'comments_count' => $ticket->comments_count,
                    'attachments_count' => $ticket->attachments_count,
                    'sprint' => $ticket->sprint?->name,
                    'assignee' => $ticket->assignee?->only('id', 'name'),
                    'labels' => $ticket->labels->map(fn (Label $label) => $label->only('id', 'name', 'color'))->values(),
                ])->values(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'prev_url' => $page->previousPageUrl(),
                'next_url' => $page->nextPageUrl(),
            ],
            'filters' => (object) $filters,
            'members' => $this->members($team),
            'labels' => $project->labels()->orderBy('name')->get(['id', 'name', 'color']),
            'sprints' => $project->sprints()->orderByDesc('starts_on')->get(['id', 'name']),
            'statuses' => TicketStatus::options(),
            'priorities' => TicketPriority::options(),
            'can' => [
                'create' => $request->user()->can('create', [Ticket::class, $project]),
                'settings' => $request->user()->can('manageLabels', $project),
            ],
        ]);
    }

    public function settings(Request $request, Team $team, Project $project): Response
    {
        Gate::authorize('manageLabels', $project);

        return Inertia::render('projects/settings', [
            'team' => $team->only('name', 'slug'),
            'project' => $this->projectData($project),
            'labels' => $project->labels()->withCount('tickets')->orderBy('name')->get(['id', 'name', 'color']),
            'can' => ['manage' => $request->user()->can('update', $project)],
        ]);
    }

    public function update(UpdateProjectRequest $request, Team $team, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet renommé.']);

        return back();
    }

    public function archive(ArchiveProjectRequest $request, Team $team, Project $project): RedirectResponse
    {
        $project->update(['archived_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet archivé : il est maintenant en lecture seule.']);

        return back();
    }

    public function restore(ArchiveProjectRequest $request, Team $team, Project $project): RedirectResponse
    {
        $project->update(['archived_at' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet restauré.']);

        return back();
    }

    /** @return array{key: string, name: string, archived: bool} */
    private function projectData(Project $project): array
    {
        return ['key' => $project->key, 'name' => $project->name, 'archived' => $project->isArchived()];
    }

    /** @return array<int, array{id: int, name: string}> */
    private function members(Team $team): array
    {
        return Membership::query()
            ->where('team_id', $team->id)
            ->with('user:id,name')
            ->get()
            ->map(fn (Membership $membership) => ['id' => $membership->user_id, 'name' => $membership->user->name])
            ->sortBy('name')
            ->values()
            ->all();
    }
}
