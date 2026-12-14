<?php

namespace App\Http\Controllers\Tickets;

use App\Actions\Tickets\AssignTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\UpdateTicketAssigneeRequest;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TicketAssigneeController extends Controller
{
    public function update(UpdateTicketAssigneeRequest $request, Team $team, Project $project, Ticket $ticket, AssignTicket $assign): RedirectResponse
    {
        $assigneeId = $request->integer('assignee_id') ?: null;

        $assign->handle($ticket, $request->user(), $assigneeId);

        Inertia::flash('toast', ['type' => 'success', 'message' => $assigneeId === null ? 'Assignation retirée.' : 'Ticket assigné.']);

        return back();
    }
}
