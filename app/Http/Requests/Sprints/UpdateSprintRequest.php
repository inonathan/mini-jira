<?php

namespace App\Http\Requests\Sprints;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSprintRequest extends FormRequest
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
        /** @var Sprint $sprint */
        $sprint = $this->route('sprint');

        return [
            'name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('sprints', 'name')->where('project_id', $project->id)->ignore($sprint->id)],
            'goal' => ['nullable', 'string', 'max:300'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Sprint $sprint */
            $sprint = $this->route('sprint');

            if ($sprint->status() === SprintStatus::Completed) {
                $validator->errors()->add('name', 'Un sprint terminé ne se modifie plus.');
            }
        }];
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
