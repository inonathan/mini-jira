<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class NotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Une case décochée n'est pas envoyée par le navigateur : une clé absente vaut « non ». */
    protected function prepareForValidation(): void
    {
        $choices = [];

        foreach (array_keys(User::NOTIFICATION_DEFAULTS) as $type) {
            $choices[$type] = $this->boolean($type);
        }

        $this->merge($choices);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [];

        foreach (array_keys(User::NOTIFICATION_DEFAULTS) as $type) {
            $rules[$type] = ['boolean'];
        }

        return $rules;
    }
}
