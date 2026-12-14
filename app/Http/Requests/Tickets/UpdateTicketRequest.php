<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketPriority;
use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('ticket'));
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
            'label_ids' => ['nullable', 'array'],
            'label_ids.*' => ['integer', Rule::exists('labels', 'id')->where('project_id', $project->id)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['label_ids.*' => 'étiquette', 'points' => 'points'];
    }
}
