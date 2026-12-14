<?php

namespace App\Http\Requests\Projects;

use App\Models\Label;
use App\Models\Project;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateLabelRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageLabels', $this->route('project'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');
        /** @var Label $label */
        $label = $this->route('label');

        return [
            'name' => [
                'required', 'string', 'min:2', 'max:40',
                Rule::unique('labels', 'name')
                    ->where('project_id', $project->id)
                    ->ignore($label->id),
            ],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ce projet a déjà une étiquette de ce nom.',
            'color.regex' => 'La couleur doit être au format #1f4fc4.',
        ];
    }
}
