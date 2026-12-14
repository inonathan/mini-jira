<?php

namespace App\Http\Requests\Tickets;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeleteTicketRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('delete', $this->route('ticket'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
