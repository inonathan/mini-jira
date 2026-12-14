<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Recherche dans les titres de tickets.
 *
 * Sur MySQL : index FULLTEXT (mots entiers ou début de mot, tous les mots demandés).
 * Ailleurs, et pour les recherches très courtes : « contient » avec LIKE.
 */
final class TicketSearch
{
    /** InnoDB n'indexe pas les mots de moins de 3 lettres (innodb_ft_min_token_size). */
    public const MIN_WORD_LENGTH = 3;

    private const MAX_WORDS = 8;

    /** Désactivé par les tests : un index FULLTEXT InnoDB ne voit pas les lignes d'une transaction non validée. */
    private static bool $fullText = true;

    public static function useFullText(bool $enabled): void
    {
        self::$fullText = $enabled;
    }

    /**
     * @param  Builder<*>|Relation<*, *, *>  $query
     */
    public static function apply(Builder|Relation $query, string $term): void
    {
        $driver = $query->getModel()->getConnection()->getDriverName();
        $boolean = self::$fullText && in_array($driver, ['mysql', 'mariadb'], true) ? self::booleanQuery($term) : null;

        if ($boolean !== null) {
            $query->whereRaw('match(title) against (? in boolean mode)', [$boolean]);

            return;
        }

        // « ! » sert de caractère d'échappement : même comportement sur MySQL et SQLite.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $query->whereRaw("title like ? escape '!'", ['%'.$escaped.'%']);
    }

    /**
     * Requête « mode booléen » : chaque mot est obligatoire et peut se terminer par n'importe quelles lettres.
     * Renvoie null quand le texte ne s'y prête pas (mot trop court, rien d'exploitable).
     */
    public static function booleanQuery(string $term): ?string
    {
        // Les opérateurs de MySQL (+ - < > ( ) ~ * " @) et les apostrophes ne sont que des séparateurs.
        $words = preg_split('/[^\p{L}\p{N}_]+/u', $term, -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false || $words === [] || count($words) > self::MAX_WORDS) {
            return null;
        }

        foreach ($words as $word) {
            if (mb_strlen($word) < self::MIN_WORD_LENGTH) {
                return null;
            }
        }

        return implode(' ', array_map(fn (string $word): string => '+'.$word.'*', $words));
    }
}
