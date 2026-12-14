<?php

namespace App\Http\Requests\Tickets;

use App\Models\Project;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTicketSprintRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('planSprint', $this->route('ticket'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            // Un sprint terminé n'accepte plus de ticket.
            'sprint_id' => ['nullable', 'integer', Rule::exists('sprints', 'id')->where('project_id', $project->id)->whereNull('completed_at')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['sprint_id.exists' => 'Ce sprint n’existe pas ou est terminé.'];
    }
}
