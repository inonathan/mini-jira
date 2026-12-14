<?php

namespace App\Http\Requests\Comments;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeleteCommentRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('delete', $this->route('comment'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
