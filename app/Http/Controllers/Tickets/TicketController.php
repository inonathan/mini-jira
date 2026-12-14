<?php

namespace App\Http\Controllers\Tickets;

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Enums\TeamRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\DeleteTicketRequest;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateTicketRequest;
use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Label;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Support\TicketHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function create(Request $request, Team $team, Project $project): Response
    {
        Gate::authorize('create', [Ticket::class, $project]);

        return Inertia::render('tickets/create', [
            'team' => $team->only('name', 'slug'),
            'project' => ['key' => $project->key, 'name' => $project->name],
            'members' => $this->members($team),
            'labels' => $this->labels($project),
            'priorities' => TicketPriority::options(),
            'points' => Ticket::POINTS,
        ]);
    }

    public function store(StoreTicketRequest $request, Team $team, Project $project, CreateTicket $createTicket): RedirectResponse
    {
        /** @var array{title: string, description?: string|null, priority: string, points?: int|null, assignee_id?: int|null, label_ids?: list<int>} $data */
        $data = $request->validated();

        $ticket = $createTicket->handle($project, $request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ticket {$project->key}-{$ticket->number} créé."]);

        return to_route('teams.projects.tickets.show', [$team, $project, $ticket]);
    }

    public function show(Request $request, Team $team, Project $project, Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->setRelation('project', $project);
        $ticket->load([
            'labels:id,name,color',
            'assignee:id,name',
            'reporter:id,name',
            'events' => fn ($events) => $events->with('user:id,name')->latest('id'),
            'comments' => fn ($comments) => $comments->with('user:id,name')->orderBy('id')->limit(200),
            'attachments' => fn ($attachments) => $attachments->with('user:id,name')->orderBy('id'),
        ]);

        $user = $request->user();
        $archived = $project->isArchived();
        $isAdmin = $team->roleOf($user) === TeamRole::Admin;

        return Inertia::render('tickets/show', [
            'team' => $team->only('name', 'slug'),
            'project' => ['key' => $project->key, 'name' => $project->name, 'archived' => $project->isArchived()],
            'ticket' => [
                'number' => $ticket->number,
                'key' => "{$project->key}-{$ticket->number}",
                'title' => $ticket->title,
                'description' => $ticket->description,
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
                'points' => $ticket->points,
                'assignee_id' => $ticket->assignee_id,
                'sprint_id' => $ticket->sprint_id,
                'reporter' => $ticket->reporter?->name,
                'label_ids' => $ticket->labels->pluck('id')->values(),
                'created_at' => $ticket->created_at?->translatedFormat('j F Y'),
                'updated_at' => $ticket->updated_at?->translatedFormat('j F Y à H:i'),
            ],
            'comments' => $ticket->comments->map(fn (Comment $comment) => [
                'id' => $comment->id,
                'author' => $comment->user_id === null ? 'Utilisateur supprimé' : $comment->user->name,
                'author_id' => $comment->user_id,
                'body' => $comment->body,
                'at' => $comment->created_at?->translatedFormat('j F Y à H:i'),
                'edited' => $comment->edited_at !== null,
                'can_edit' => ! $archived && $comment->user_id === $user->id,
                'can_delete' => ! $archived && ($comment->user_id === $user->id || $isAdmin),
            ])->values(),
            'attachments' => $ticket->attachments->map(fn (Attachment $attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'size' => $attachment->size,
                'uploader' => $attachment->user_id === null ? 'Utilisateur supprimé' : $attachment->user->name,
                'at' => $attachment->created_at?->translatedFormat('j F Y'),
                'can_delete' => ! $archived && ($attachment->user_id === $user->id || $isAdmin),
            ])->values(),
            'history' => TicketHistory::present($ticket->events),
            'members' => $this->members($team),
            'labels' => $this->labels($project),
            'sprints' => $project->sprints()->whereNull('completed_at')->orderByDesc('starts_on')->get(['id', 'name']),
            'statuses' => TicketStatus::options(),
            'priorities' => TicketPriority::options(),
            'points' => Ticket::POINTS,
            'can' => [
                'update' => $user->can('update', $ticket),
                'assign' => $user->can('assign', $ticket),
                'plan' => $user->can('planSprint', $ticket),
                'interact' => ! $archived,
                'delete' => $user->can('delete', $ticket),
            ],
        ]);
    }

    public function update(UpdateTicketRequest $request, Team $team, Project $project, Ticket $ticket, UpdateTicket $updateTicket): RedirectResponse
    {
        /** @var array{title: string, description?: string|null, priority: string, points?: int|null, label_ids?: list<int>} $data */
        $data = $request->validated();

        $updateTicket->handle($ticket, $request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ticket enregistré.']);

        return back();
    }

    public function destroy(DeleteTicketRequest $request, Team $team, Project $project, Ticket $ticket): RedirectResponse
    {
        $ticket->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ticket supprimé.']);

        return to_route('teams.projects.show', [$team, $project]);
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

    /** @return array<int, array{id: int, name: string, color: string}> */
    private function labels(Project $project): array
    {
        return $project->labels()->orderBy('name')->get()
            ->map(fn (Label $label) => ['id' => $label->id, 'name' => $label->name, 'color' => $label->color])
            ->all();
    }
}
