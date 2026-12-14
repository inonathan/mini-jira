<?php

namespace App\Http\Controllers\Projects;

use App\Enums\SprintStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\BoardRequest;
use App\Models\Label;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    /** Nombre maximal de cartes affichées : au-delà, on invite à filtrer. */
    private const LIMIT = 300;

    public function show(BoardRequest $request, Team $team, Project $project): Response
    {
        $sprints = $project->sprints()->orderByDesc('starts_on')->get();
        $active = $sprints->first(fn (Sprint $sprint) => $sprint->status() === SprintStatus::Active);

        // Sans choix explicite, le tableau montre le sprint en cours, ou tout le projet s'il n'y en a pas.
        $sprint = $request->validated('sprint') ?? ($active !== null ? (string) $active->id : 'all');
        $assignee = $request->validated('assignee');

        $query = $project->tickets()
            ->with(['assignee:id,name', 'labels:id,name,color'])
            ->withCount(['comments', 'attachments']);

        if ($sprint === 'none') {
            $query->whereNull('sprint_id');
        } elseif ($sprint !== 'all') {
            $query->where('sprint_id', (int) $sprint);
        }

        if (is_string($assignee) && $assignee !== '') {
            match ($assignee) {
                'none' => $query->whereNull('assignee_id'),
                'me' => $query->where('assignee_id', $request->user()->id),
                default => $query->where('assignee_id', (int) $assignee),
            };
        }

        $tickets = $query->orderBy('position')->orderBy('number')->limit(self::LIMIT + 1)->get();
        $truncated = $tickets->count() > self::LIMIT;
        $tickets = $tickets->take(self::LIMIT);

        $columns = collect(TicketStatus::cases())->map(fn (TicketStatus $status) => [
            'status' => $status->value,
            'label' => $status->label(),
            'tickets' => $tickets->where('status', $status)->map(fn (Ticket $ticket) => [
                'number' => $ticket->number,
                'key' => "{$project->key}-{$ticket->number}",
                'title' => $ticket->title,
                'priority' => $ticket->priority->value,
                'priority_label' => $ticket->priority->label(),
                'points' => $ticket->points,
                'comments_count' => $ticket->comments_count,
                'attachments_count' => $ticket->attachments_count,
                'assignee' => $ticket->assignee?->only('id', 'name'),
                'labels' => $ticket->labels->map(fn (Label $label) => $label->only('id', 'name', 'color'))->values(),
            ])->values(),
        ])->values();

        return Inertia::render('projects/board', [
            'team' => $team->only('name', 'slug'),
            'project' => ['key' => $project->key, 'name' => $project->name, 'archived' => $project->isArchived()],
            'columns' => $columns,
            'truncated' => $truncated,
            'filters' => ['sprint' => $sprint, 'assignee' => $assignee ?? ''],
            'sprint' => $this->summary($sprints, $sprint),
            'sprints' => $sprints->map(fn (Sprint $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'status_label' => $item->status()->label(),
            ])->values(),
            'members' => Membership::query()
                ->where('team_id', $team->id)
                ->with('user:id,name')
                ->get()
                ->map(fn (Membership $membership) => ['id' => $membership->user_id, 'name' => $membership->user->name])
                ->sortBy('name')
                ->values(),
            'can' => [
                'create' => $request->user()->can('create', [Ticket::class, $project]),
                'move' => ! $project->isArchived(),
            ],
        ]);
    }

    /**
     * Bilan du sprint affiché (sur tous ses tickets, quel que soit le filtre de personne).
     *
     * @param  Collection<int, Sprint>  $sprints
     * @return array<string, mixed>|null
     */
    private function summary(Collection $sprints, string $selected): ?array
    {
        $sprint = ctype_digit($selected) ? $sprints->firstWhere('id', (int) $selected) : null;

        if (! $sprint instanceof Sprint) {
            return null;
        }

        $totals = $sprint->tickets()
            ->toBase()
            ->selectRaw("count(*) as total, coalesce(sum(case when status = 'done' then 1 else 0 end), 0) as done, coalesce(sum(points), 0) as points")
            ->first();

        return [
            'name' => $sprint->name,
            'goal' => $sprint->goal,
            'starts_on' => $sprint->starts_on->toDateString(),
            'ends_on' => $sprint->ends_on->toDateString(),
            'status' => $sprint->status()->value,
            'days_left' => max(0, (int) ceil(now()->startOfDay()->diffInDays($sprint->ends_on->copy()->startOfDay(), false))),
            'total' => (int) ($totals->total ?? 0),
            'done' => (int) ($totals->done ?? 0),
            'points' => (int) ($totals->points ?? 0),
        ];
    }
}
