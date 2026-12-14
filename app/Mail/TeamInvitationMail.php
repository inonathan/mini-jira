<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamInvitationMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    /** Une invitation annulée avant l'envoi n'est tout simplement pas envoyée. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Invitation $invitation, public string $token)
    {
        // N'envoie qu'après la validation de la transaction.
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Invitation à rejoindre l’équipe {$this->invitation->team->name}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.team-invitation', with: [
            'teamName' => $this->invitation->team->name,
            'roleLabel' => $this->invitation->role->label(),
            'url' => route('invitations.show', $this->token),
            'expiresOn' => $this->invitation->expires_at->translatedFormat('j F Y'),
        ]);
    }
}
