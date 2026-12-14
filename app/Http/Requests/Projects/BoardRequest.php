<?php

namespace App\Http\Requests\Projects;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Filtres du tableau, conservés dans l'adresse. */
class BoardRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('view', $this->route('project'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'sprint' => ['nullable', 'string', 'regex:/^(none|all|\d+)$/'],
            'assignee' => ['nullable', 'string', 'regex:/^(me|none|\d+)$/'],
        ];
    }
}
