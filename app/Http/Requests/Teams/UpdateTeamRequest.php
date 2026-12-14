<?php

namespace App\Http\Requests\Teams;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateTeamRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('team'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'min:2', 'max:60']];
    }
}
