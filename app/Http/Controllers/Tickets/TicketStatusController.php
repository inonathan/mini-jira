<?php

namespace App\Http\Controllers\Tickets;

use App\Actions\Tickets\ChangeTicketStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\UpdateTicketStatusRequest;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TicketStatusController extends Controller
{
    public function update(UpdateTicketStatusRequest $request, Team $team, Project $project, Ticket $ticket, ChangeTicketStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($ticket, $request->user(), TicketStatus::from($request->string('status')->toString()));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Statut modifié.']);

        return back();
    }
}
