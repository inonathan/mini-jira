<?php

namespace App\Http\Requests\Projects;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Filtres de la liste, conservés dans l'adresse. */
class ListTicketsRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('view', $this->route('project'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'assignee' => ['nullable', 'string', 'regex:/^(me|none|\d+)$/'],
            'label' => ['nullable', 'integer'],
            'sprint' => ['nullable', 'string', 'regex:/^(none|\d+)$/'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
