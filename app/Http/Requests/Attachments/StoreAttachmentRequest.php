<?php

namespace App\Http\Requests\Attachments;

use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('interact', $this->route('ticket'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // L'extension ET le contenu réel du fichier doivent correspondre à un type autorisé.
            'file' => [
                'required', 'file',
                'max:'.Attachment::MAX_KILOBYTES,
                'extensions:'.implode(',', Attachment::EXTENSIONS),
                'mimes:'.implode(',', Attachment::EXTENSIONS),
            ],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Ticket $ticket */
            $ticket = $this->route('ticket');

            if ($ticket->attachments()->count() >= Attachment::MAX_PER_TICKET) {
                $validator->errors()->add('file', 'Un ticket accepte au plus '.Attachment::MAX_PER_TICKET.' pièces jointes.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
            'file.extensions' => 'Types acceptés : '.implode(', ', Attachment::EXTENSIONS).'.',
            'file.mimes' => 'Types acceptés : '.implode(', ', Attachment::EXTENSIONS).'.',
            'file.uploaded' => 'Le fichier n’a pas pu être envoyé (trop volumineux ?).',
        ];
    }
}
