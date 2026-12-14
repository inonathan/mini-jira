<?php

namespace App\Support;

/**
 * Une mention s'écrit « @[Prénom Nom](12) » dans le texte d'un commentaire :
 * le nom sert à l'affichage, le numéro à retrouver la personne.
 */
final class Mentions
{
    private const PATTERN = '/@\[([^\]\n]{1,100})\]\((\d+)\)/u';

    /** @return list<int> */
    public static function userIds(string $body): array
    {
        preg_match_all(self::PATTERN, $body, $matches);

        return array_values(array_unique(array_map('intval', $matches[2])));
    }

    /** Texte lisible : « @[Alice Roy](3) » devient « @Alice Roy ». */
    public static function plain(string $body): string
    {
        return (string) preg_replace(self::PATTERN, '@$1', $body);
    }
}
