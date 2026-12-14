<?php

namespace App\Http\Requests\Sprints;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Démarrer, terminer ou supprimer un sprint : aucune donnée à valider. */
class SprintActionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageSprints', $this->route('project'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
