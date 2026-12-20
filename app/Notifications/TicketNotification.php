<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

/** Base des courriels liés à un ticket : envoyés en file d'attente, après validation de la transaction. */
abstract class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Un ticket supprimé avant l'envoi n'envoie rien. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ticket $ticket, public User $actor)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        // Les comptes de démonstration sont fictifs : aucun courriel ne leur est destiné.
        return $notifiable instanceof User && $notifiable->isDemo() ? [] : ['mail'];
    }

    /** Clé du choix de courriel (voir User::NOTIFICATION_DEFAULTS). */
    abstract protected function preference(): string;

    /** Vérifié au moment de l'envoi : un choix modifié entre-temps est respecté. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return ! $notifiable instanceof User || $notifiable->wantsNotification($this->preference());
    }

    abstract protected function subject(): string;

    abstract protected function line(): string;

    protected function excerpt(): ?string
    {
        return null;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->ticket->loadMissing('project.team');
        $project = $this->ticket->project;
        $key = "{$project->key}-{$this->ticket->number}";

        $message = (new MailMessage)
            ->subject("[{$key}] ".$this->subject())
            ->greeting('Bonjour,')
            ->line(self::escape("{$this->actor->name} {$this->line()}"))
            ->line(self::escape("{$key} : {$this->ticket->title}"));

        if (($excerpt = $this->excerpt()) !== null) {
            $message->line('> '.self::escape($excerpt));
        }

        return $message
            ->action('Ouvrir le ticket', route('teams.projects.tickets.show', [$project->team, $project, $this->ticket]))
            ->salutation('— '.config('app.name'));
    }

    /** Le texte des personnes est du Markdown dans un courriel : on neutralise la mise en forme. */
    protected static function escape(string $text): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!<>|~])/', '\\\\$1', $text);
    }
}
