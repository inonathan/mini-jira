<?php

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

test('la commande de mesure refuse de tourner hors MySQL', function () {
    $this->artisan('perf:benchmark', ['--tickets' => 1000])
        ->expectsOutputToContain('MySQL')
        ->assertFailed();

    expect(Ticket::query()->count())->toBe(0);
})->skip(fn () => in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true), 'La commande tourne normalement sur MySQL (cas de la CI).');

test('la recherche sans index FULLTEXT trouve les mots entiers et les morceaux de mots', function () {
    [$project, , , $developer] = projectWithRoles();
    Ticket::factory()->for($project)->create(['number' => 1, 'title' => 'Corriger le formulaire de contact']);
    Ticket::factory()->for($project)->create(['number' => 2, 'title' => 'Ajouter la pagination']);
    Ticket::factory()->for($project)->create(['number' => 3, 'title' => '100% fiable']);

    $numbers = fn (string $q): array => collect(ticketsProp(
        $this->actingAs($developer)->get(listUrl($project, '?'.http_build_query(['q' => $q]))),
    )['data'])->pluck('number')->all();

    expect($numbers('formulaire'))->toBe([1])
        ->and($numbers('inat'))->toBe([2])
        ->and($numbers('100%'))->toBe([3])
        ->and($numbers('introuvable'))->toBe([]);
});
