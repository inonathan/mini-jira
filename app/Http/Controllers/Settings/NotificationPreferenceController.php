<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\NotificationPreferencesRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class NotificationPreferenceController extends Controller
{
    public function update(NotificationPreferencesRequest $request): RedirectResponse
    {
        $choices = [];

        foreach (array_keys(User::NOTIFICATION_DEFAULTS) as $type) {
            $choices[$type] = $request->boolean($type);
        }

        $request->user()->forceFill(['notification_preferences' => $choices])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Préférences enregistrées.']);

        return back();
    }
}
