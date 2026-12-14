<?php

use App\Support\TicketSearch;

test('chaque mot devient obligatoire et peut se prolonger', function () {
    expect(TicketSearch::booleanQuery('formulaire contact'))->toBe('+formulaire* +contact*');
});

test('les opérateurs de recherche de MySQL sont neutralisés', function () {
    expect(TicketSearch::booleanQuery('+login -admin* "a" (test) ~x @y <z>'))->toBeNull();
    expect(TicketSearch::booleanQuery('+login -admin* (test)'))->toBe('+login* +admin* +test*');
    expect(TicketSearch::booleanQuery('"formulaire"'))->toBe('+formulaire*');
});

test('l’apostrophe et la ponctuation séparent les mots', function () {
    expect(TicketSearch::booleanQuery('l’export CSV, vite !'))->toBeNull();
    expect(TicketSearch::booleanQuery('export-csv'))->toBe('+export* +csv*');
});

test('les accents sont conservés', function () {
    expect(TicketSearch::booleanQuery('étiquette sécurité'))->toBe('+étiquette* +sécurité*');
});

test('un mot trop court ou une recherche vide retombe sur la recherche simple', function () {
    expect(TicketSearch::booleanQuery('ab'))->toBeNull()
        ->and(TicketSearch::booleanQuery('page de connexion'))->toBeNull()
        ->and(TicketSearch::booleanQuery('   '))->toBeNull()
        ->and(TicketSearch::booleanQuery('+-*'))->toBeNull();
});

test('une recherche beaucoup trop longue retombe sur la recherche simple', function () {
    expect(TicketSearch::booleanQuery('un deux trois quatre cinq six sept huit neuf'))->toBeNull();
});
