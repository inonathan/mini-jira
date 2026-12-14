<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\DeleteLabelRequest;
use App\Http\Requests\Projects\StoreLabelRequest;
use App\Http\Requests\Projects\UpdateLabelRequest;
use App\Models\Label;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class LabelController extends Controller
{
    public function store(StoreLabelRequest $request, Team $team, Project $project): RedirectResponse
    {
        $project->labels()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Étiquette ajoutée.']);

        return back();
    }

    public function update(UpdateLabelRequest $request, Team $team, Project $project, Label $label): RedirectResponse
    {
        $label->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Étiquette modifiée.']);

        return back();
    }

    public function destroy(DeleteLabelRequest $request, Team $team, Project $project, Label $label): RedirectResponse
    {
        $label->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Étiquette supprimée.']);

        return back();
    }
}
