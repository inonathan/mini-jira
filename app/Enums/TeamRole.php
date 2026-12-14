<?php

namespace App\Enums;

enum TeamRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Developer = 'developer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Manager => 'Gestionnaire',
            self::Developer => 'Développeur',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Paramètre l’espace, les projets et les équipes. Seul rôle autorisé à supprimer un ticket ou à modifier les accès.',
            self::Manager => 'Planifie le sprint, crée et assigne les tickets, suit l’avancement. Ne supprime pas de ticket et ne touche pas aux accès.',
            self::Developer => 'Travaille sur les tickets de ses équipes : statut, commentaires, pièces jointes. Ne crée ni n’assigne de ticket.',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role) => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
