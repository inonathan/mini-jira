<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketPriority;
use App\Models\Project;
use App\Models\Ticket;
use App\Rules\TeamMember;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('create', [Ticket::class, $this->route('project')]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'points' => ['nullable', 'integer', Rule::in(Ticket::POINTS)],
            'assignee_id' => ['nullable', 'integer', new TeamMember($project->team_id)],
            'label_ids' => ['nullable', 'array'],
            'label_ids.*' => ['integer', Rule::exists('labels', 'id')->where('project_id', $project->id)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['assignee_id' => 'assigné', 'label_ids.*' => 'étiquette', 'points' => 'points'];
    }
}
