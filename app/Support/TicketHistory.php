<?php

namespace App\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Support\Collection;

/** Met l'historique d'un ticket en phrases lisibles. */
final class TicketHistory
{
    /**
     * @param  Collection<int, TicketEvent>  $events
     * @return array<int, array{id: int, author: string, author_id: int|null, text: string, at: string}>
     */
    public static function present(Collection $events): array
    {
        $userIds = $events->where('type', 'assignee')
            ->flatMap(fn (TicketEvent $event) => [$event->old_value, $event->new_value])
            ->filter()
            ->unique()
            ->all();

        /** @var Collection<int, string> $names */
        $names = $userIds === []
            ? collect()
            : User::withTrashed()->whereIn('id', $userIds)->pluck('name', 'id');

        return $events->map(fn (TicketEvent $event) => [
            'id' => $event->id,
            'author' => $event->user_id === null ? 'Utilisateur supprimé' : $event->user->name,
            'author_id' => $event->user_id,
            'text' => self::sentence($event, $names),
            'at' => $event->created_at?->translatedFormat('j F Y à H:i') ?? '',
        ])->values()->all();
    }

    /** @param  Collection<int, string>  $names */
    private static function sentence(TicketEvent $event, Collection $names): string
    {
        return match ($event->type) {
            'created' => 'a créé le ticket.',
            'status' => sprintf('a changé le statut : %s → %s.', self::status($event->old_value), self::status($event->new_value)),
            'priority' => sprintf('a changé la priorité : %s → %s.', self::priority($event->old_value), self::priority($event->new_value)),
            'assignee' => match (true) {
                $event->new_value === null => 'a retiré l’assignation.',
                default => 'a assigné le ticket à '.($names[(int) $event->new_value] ?? 'Utilisateur supprimé').'.',
            },
            'sprint' => match (true) {
                $event->new_value === null => sprintf('a retiré le ticket du sprint « %s ».', $event->old_value),
                $event->old_value === null => sprintf('a ajouté le ticket au sprint « %s ».', $event->new_value),
                default => sprintf('a déplacé le ticket du sprint « %s » vers « %s ».', $event->old_value, $event->new_value),
            },
            'attachment_added' => sprintf('a joint le fichier « %s ».', $event->new_value),
            'attachment_removed' => sprintf('a retiré le fichier « %s ».', $event->old_value),
            'labels' => sprintf('a modifié les étiquettes : %s → %s.', $event->old_value ?: 'aucune', $event->new_value ?: 'aucune'),
            default => 'a modifié le ticket.',
        };
    }

    private static function status(?string $value): string
    {
        return $value === null ? '—' : TicketStatus::from($value)->label();
    }

    private static function priority(?string $value): string
    {
        return $value === null ? '—' : TicketPriority::from($value)->label();
    }
}
