<?php

namespace App\Http\Requests\Projects;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeleteLabelRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageLabels', $this->route('project'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
