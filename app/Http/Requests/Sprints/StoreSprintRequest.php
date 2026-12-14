<?php

namespace App\Http\Requests\Sprints;

use App\Models\Project;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreSprintRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageSprints', $this->route('project'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('sprints', 'name')->where('project_id', $project->id)],
            'goal' => ['nullable', 'string', 'max:300'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ce projet a déjà un sprint de ce nom.',
            'ends_on.after_or_equal' => 'La fin ne peut pas précéder le début.',
        ];
    }
}
