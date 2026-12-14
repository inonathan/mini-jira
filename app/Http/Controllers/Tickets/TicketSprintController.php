<?php

namespace App\Http\Controllers\Tickets;

use App\Actions\Tickets\PlanTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\UpdateTicketSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TicketSprintController extends Controller
{
    public function update(UpdateTicketSprintRequest $request, Team $team, Project $project, Ticket $ticket, PlanTicket $planTicket): RedirectResponse
    {
        $sprintId = $request->validated('sprint_id');
        $sprint = $sprintId === null ? null : $project->sprints()->findOrFail($sprintId);

        $planTicket->handle($ticket, $request->user(), $sprint instanceof Sprint ? $sprint : null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Planification enregistrée.']);

        return back();
    }
}
