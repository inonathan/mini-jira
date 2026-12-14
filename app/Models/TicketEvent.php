<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Une ligne de l'historique d'un ticket. Les personnes sont enregistrées par
 * identifiant (jamais par nom) pour que la suppression d'un compte les efface.
 *
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string $type
 * @property string|null $old_value
 * @property string|null $new_value
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['ticket_id', 'user_id', 'type', 'old_value', 'new_value'])]
class TicketEvent extends Model
{
    public const UPDATED_AT = null;

    public static function record(Ticket $ticket, ?User $user, string $type, ?string $old = null, ?string $new = null): self
    {
        return static::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->id,
            'type' => $type,
            'old_value' => $old,
            'new_value' => $new,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
