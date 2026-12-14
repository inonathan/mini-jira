<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('create', [Project::class, $this->route('team')]);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('key'))) {
            $this->merge(['key' => Str::upper(trim($this->input('key')))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Team $team */
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'key' => [
                'required', 'string', 'regex:/^[A-Z]{2,5}$/',
                Rule::unique('projects', 'key')->where('team_id', $team->id),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'key.regex' => 'La clé comporte de 2 à 5 lettres, sans accent (ex. WEB).',
            'key.unique' => 'Un projet de cette équipe utilise déjà cette clé.',
        ];
    }
}
