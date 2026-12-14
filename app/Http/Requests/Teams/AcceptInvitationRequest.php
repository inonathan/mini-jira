<?php

namespace App\Http\Requests\Teams;

use App\Models\Invitation;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

class AcceptInvitationRequest extends FormRequest
{
    /** Seule l'adresse invitée peut accepter. */
    public function authorize(): Response
    {
        return $this->invitation()->isFor($this->user())
            ? Response::allow()
            : Response::deny('Cette invitation a été envoyée à une autre adresse.');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    public function invitation(): Invitation
    {
        return Invitation::query()
            ->where('token', Invitation::hashToken((string) $this->route('token')))
            ->firstOrFail();
    }
}
