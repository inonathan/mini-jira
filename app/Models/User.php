<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property array<string, bool>|null $notification_preferences
 * @property Carbon|null $demo_expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    use SoftDeletes;

    /**
     * Courriels que l'on peut activer ou non, avec leur valeur par défaut.
     * Les clés vont dans `notification_preferences` ; une clé absente prend la valeur ci-dessous.
     */
    public const NOTIFICATION_DEFAULTS = [
        'assigned' => true,
        'mentioned' => true,
        'commented' => true,
        'status_changed' => false,
    ];

    /** Compte temporaire créé par « Essayer la démo » : fictif, restreint et supprimé à l'expiration. */
    public function isDemo(): bool
    {
        return $this->demo_expires_at !== null;
    }

    /** La personne veut-elle ce courriel ? (type : une clé de NOTIFICATION_DEFAULTS) */
    public function wantsNotification(string $type): bool
    {
        return (bool) ($this->notification_preferences[$type] ?? self::NOTIFICATION_DEFAULTS[$type] ?? true);
    }

    /** @return array<string, bool> */
    public function notificationChoices(): array
    {
        $choices = [];

        foreach (array_keys(self::NOTIFICATION_DEFAULTS) as $type) {
            $choices[$type] = $this->wantsNotification($type);
        }

        return $choices;
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'notification_preferences' => 'array',
            'demo_expires_at' => 'datetime',
        ];
    }
}
