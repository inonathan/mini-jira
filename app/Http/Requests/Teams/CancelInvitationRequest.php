<?php

namespace App\Http\Requests\Teams;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CancelInvitationRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('invite', $this->route('team'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [];
    }
}
