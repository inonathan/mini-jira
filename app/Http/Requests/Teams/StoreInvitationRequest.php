<?php

namespace App\Http\Requests\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('invite', $this->route('team'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', $this->notAlreadyMember(...)],
            'role' => ['required', Rule::enum(TeamRole::class)],
        ];
    }

    private function notAlreadyMember(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var Team $team */
        $team = $this->route('team');

        $user = User::query()->where('email', $value)->first();

        if ($user !== null && $team->roleOf($user) !== null) {
            $fail('Cette personne fait déjà partie de l’équipe.');
        }
    }
}
