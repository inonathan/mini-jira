<?php

namespace App\Http\Controllers\Sprints;

use App\Actions\Sprints\CompleteSprint;
use App\Actions\Sprints\DeleteSprint;
use App\Actions\Sprints\StartSprint;
use App\Enums\SprintStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sprints\SprintActionRequest;
use App\Http\Requests\Sprints\StoreSprintRequest;
use App\Http\Requests\Sprints\UpdateSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SprintController extends Controller
{
    public function index(Request $request, Team $team, Project $project): Response
    {
        Gate::authorize('view', $project);

        $sprints = $project->sprints()
            ->withCount([
                'tickets',
                'tickets as done_count' => fn ($tickets) => $tickets->where('status', TicketStatus::Done->value),
            ])
            ->withSum('tickets as points_total', 'points')
            ->orderByDesc('starts_on')
            ->get()
            ->sortBy(fn (Sprint $sprint) => match ($sprint->status()) {
                SprintStatus::Active => 0,
                SprintStatus::Planned => 1,
                SprintStatus::Completed => 2,
            })
            ->map(fn (Sprint $sprint) => [
                'id' => $sprint->id,
                'name' => $sprint->name,
                'goal' => $sprint->goal,
                'starts_on' => $sprint->starts_on->toDateString(),
                'ends_on' => $sprint->ends_on->toDateString(),
                'starts_label' => $sprint->starts_on->translatedFormat('j F Y'),
                'ends_label' => $sprint->ends_on->translatedFormat('j F Y'),
                'status' => $sprint->status()->value,
                'status_label' => $sprint->status()->label(),
                'tickets_count' => (int) $sprint->getAttribute('tickets_count'),
                'done_count' => (int) $sprint->getAttribute('done_count'),
                'points_total' => (int) $sprint->getAttribute('points_total'),
            ])
            ->values();

        return Inertia::render('projects/sprints', [
            'team' => $team->only('name', 'slug'),
            'project' => ['key' => $project->key, 'name' => $project->name, 'archived' => $project->isArchived()],
            'sprints' => $sprints,
            'backlog_count' => $project->tickets()->whereNull('sprint_id')->count(),
            'can' => ['manage' => $request->user()->can('manageSprints', $project)],
        ]);
    }

    public function store(StoreSprintRequest $request, Team $team, Project $project): RedirectResponse
    {
        $project->sprints()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sprint créé.']);

        return back();
    }

    public function update(UpdateSprintRequest $request, Team $team, Project $project, Sprint $sprint): RedirectResponse
    {
        $sprint->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sprint modifié.']);

        return back();
    }

    public function start(SprintActionRequest $request, Team $team, Project $project, Sprint $sprint, StartSprint $startSprint): RedirectResponse
    {
        $startSprint->handle($sprint);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sprint démarré.']);

        return back();
    }

    public function complete(SprintActionRequest $request, Team $team, Project $project, Sprint $sprint, CompleteSprint $completeSprint): RedirectResponse
    {
        $released = $completeSprint->handle($sprint, $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $released === 0
                ? 'Sprint terminé.'
                : "Sprint terminé : {$released} ticket(s) non terminé(s) retournent au backlog.",
        ]);

        return back();
    }

    public function destroy(SprintActionRequest $request, Team $team, Project $project, Sprint $sprint, DeleteSprint $deleteSprint): RedirectResponse
    {
        $deleteSprint->handle($sprint, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sprint supprimé.']);

        return back();
    }
}
