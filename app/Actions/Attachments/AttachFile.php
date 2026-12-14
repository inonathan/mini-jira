<?php

namespace App\Actions\Attachments;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachFile
{
    public function handle(Ticket $ticket, User $uploader, UploadedFile $file): Attachment
    {
        // Nom aléatoire dans le stockage : le nom envoyé par le navigateur ne sert qu'à l'affichage.
        $extension = strtolower($file->getClientOriginalExtension());
        $path = Storage::disk(Attachment::DISK)->putFileAs(
            "tickets/{$ticket->id}",
            $file,
            Str::ulid().'.'.$extension,
        );

        if ($path === false) {
            abort(500, 'Le fichier n’a pas pu être enregistré.');
        }

        return DB::transaction(function () use ($ticket, $uploader, $file, $path) {
            $name = $this->displayName($file->getClientOriginalName());

            $attachment = $ticket->attachments()->create([
                'user_id' => $uploader->id,
                'path' => $path,
                'original_name' => $name,
                'mime_type' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
            ]);

            TicketEvent::record($ticket, $uploader, 'attachment_added', null, $name);

            return $attachment;
        });
    }

    /** Retire séparateurs de dossier et caractères de contrôle, limite la longueur. */
    private function displayName(string $name): string
    {
        $clean = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', $name));

        return Str::limit($clean === '' ? 'fichier' : $clean, 150, '');
    }
}
