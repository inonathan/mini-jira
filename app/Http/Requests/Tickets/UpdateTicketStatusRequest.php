<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('changeStatus', $this->route('ticket'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TicketStatus::class), $this->requiresAssignee(...)],
        ];
    }

    /** Un ticket ne passe « En cours » que s'il est assigné. */
    private function requiresAssignee(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        if ($value === TicketStatus::InProgress->value && $ticket->assignee_id === null) {
            $fail('Assignez le ticket avant de le passer « En cours ».');
        }
    }
}
