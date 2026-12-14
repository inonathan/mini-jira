<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Rules\TeamMember;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateTicketAssigneeRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('assign', $this->route('ticket'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'assignee_id' => ['nullable', 'integer', new TeamMember($project->team_id)],
        ];
    }

    /**
     * Retirer l'assigné d'un ticket « En cours » le laisserait sans responsable.
     * Une valeur vide saute les règles ordinaires : la vérification passe donc par ici.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Ticket $ticket */
            $ticket = $this->route('ticket');

            if ($this->input('assignee_id') === null && $ticket->status === TicketStatus::InProgress) {
                $validator->errors()->add('assignee_id', 'Un ticket « En cours » doit rester assigné. Changez d’abord son statut.');
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['assignee_id' => 'assigné'];
    }
}
