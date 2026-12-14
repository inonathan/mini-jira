<?php

namespace App\Support;

use App\Enums\TeamRole;

/**
 * Ce que chaque rôle peut faire, tel qu'affiché sur la page « Rôles et permissions ».
 * Les règles réelles vivent dans les politiques (app/Policies) ; un test vérifie
 * que ce tableau reste identique à ce qu'elles autorisent.
 */
final class RoleMatrix
{
    /** @return list<array{key: string, label: string, hint: string, roles: list<TeamRole>}> */
    public static function permissions(): array
    {
        $all = TeamRole::cases();
        $leads = [TeamRole::Admin, TeamRole::Manager];
        $admin = [TeamRole::Admin];

        return [
            ['key' => 'view', 'label' => 'Voir les tickets', 'hint' => 'Un développeur ne voit que les projets de ses équipes.', 'roles' => $all],
            ['key' => 'create', 'label' => 'Créer un ticket', 'hint' => 'Réservé aux administrateurs et aux gestionnaires.', 'roles' => $leads],
            ['key' => 'update', 'label' => 'Modifier un ticket', 'hint' => 'Titre, description, priorité et étiquettes.', 'roles' => $all],
            ['key' => 'assign', 'label' => 'Assigner un ticket', 'hint' => 'Choisir le membre responsable du ticket.', 'roles' => $leads],
            ['key' => 'status', 'label' => 'Changer le statut', 'hint' => 'Déplacer la carte entre les colonnes du tableau.', 'roles' => $all],
            ['key' => 'delete', 'label' => 'Supprimer un ticket', 'hint' => 'Suppression définitive, avec ses commentaires.', 'roles' => $admin],
            ['key' => 'comment', 'label' => 'Commenter et mentionner', 'hint' => 'Commentaires, mentions @ et pièces jointes.', 'roles' => $all],
            ['key' => 'sprints', 'label' => 'Gérer les sprints et les étiquettes', 'hint' => 'Planifier, clôturer, placer des tickets, créer des étiquettes.', 'roles' => $leads],
            ['key' => 'projects', 'label' => 'Gérer projets et équipes', 'hint' => 'Créer, renommer et archiver un projet ; renommer l’équipe.', 'roles' => $admin],
            ['key' => 'members', 'label' => 'Gérer les rôles et les invitations', 'hint' => 'Inviter, attribuer les rôles, retirer des membres.', 'roles' => $admin],
        ];
    }
}
