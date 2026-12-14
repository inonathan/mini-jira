<?php

namespace App\Http\Controllers\Comments;

use App\Actions\Attachments\AttachFile;
use App\Actions\Attachments\RemoveAttachment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attachments\DeleteAttachmentRequest;
use App\Http\Requests\Attachments\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(StoreAttachmentRequest $request, Team $team, Project $project, Ticket $ticket, AttachFile $attachFile): RedirectResponse
    {
        $attachFile->handle($ticket, $request->user(), $request->file('file'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fichier joint.']);

        return back();
    }

    /**
     * Le fichier passe par l'application : les droits sont vérifiés à chaque téléchargement
     * et il n'existe aucune adresse publique. Toujours en téléchargement, jamais affiché dans la page.
     */
    public function show(Request $request, Team $team, Project $project, Ticket $ticket, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        $disk = Storage::disk(Attachment::DISK);

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(DeleteAttachmentRequest $request, Team $team, Project $project, Ticket $ticket, Attachment $attachment, RemoveAttachment $removeAttachment): RedirectResponse
    {
        $removeAttachment->handle($attachment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fichier retiré.']);

        return back();
    }
}
