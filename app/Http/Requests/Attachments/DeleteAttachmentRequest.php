<?php

namespace App\Http\Requests\Attachments;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeleteAttachmentRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('delete', $this->route('attachment'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
