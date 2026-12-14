<?php

namespace App\Models;

use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property Carbon|null $created_at
 * @property-read Ticket $ticket
 * @property-read User|null $user
 */
#[Fillable(['ticket_id', 'user_id', 'path', 'original_name', 'mime_type', 'size'])]
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    /** Disque de stockage : MinIO en développement, S3 en production. */
    public const DISK = 'attachments';

    /** Taille maximale en kilo-octets (10 Mo). */
    public const MAX_KILOBYTES = 10240;

    /** Nombre maximal de pièces jointes par ticket. */
    public const MAX_PER_TICKET = 10;

    /**
     * Types acceptés. Pas de SVG ni de HTML : ils peuvent contenir du code qui s'exécute.
     *
     * @var list<string>
     */
    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf', 'txt', 'md', 'csv', 'zip'];

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
