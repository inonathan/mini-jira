<?php

namespace App\Http\Requests\Teams;

use App\Enums\TeamRole;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateMembershipRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('membership'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['role' => ['required', Rule::enum(TeamRole::class)]];
    }
}
