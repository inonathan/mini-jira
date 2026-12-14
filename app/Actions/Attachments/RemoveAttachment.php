<?php

namespace App\Actions\Attachments;

use App\Models\Attachment;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RemoveAttachment
{
    public function handle(Attachment $attachment, User $actor): void
    {
        DB::transaction(function () use ($attachment, $actor) {
            $ticket = $attachment->ticket;
            $attachment->delete();
            TicketEvent::record($ticket, $actor, 'attachment_removed', $attachment->original_name, null);
        });

        // Le fichier n'est effacé qu'une fois la base à jour.
        Storage::disk(Attachment::DISK)->delete($attachment->path);
    }
}
