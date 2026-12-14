<?php

use App\Models\Team;
use App\Models\User;

test('une page introuvable affiche la page d’erreur de l’application', function () {
    config(['app.debug' => false]);

    $this->get('/cette-page-n-existe-pas')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page->component('error')->where('status', 404)->where('message', null));
});

test('un refus garde le message de la politique et une équipe inconnue reste introuvable', function () {
    config(['app.debug' => false]);
    [$team, , , $developer] = teamWithRoles();

    $this->actingAs($developer)->post(route('teams.projects.store', $team), ['name' => 'Site web', 'key' => 'WEB'])
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('error')
            ->where('status', 403)
            ->where('message', 'Seul un administrateur crée des projets.'));

    $this->actingAs(User::factory()->create())->get(route('teams.show', Team::factory()->create()))
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page->component('error')->where('status', 404));
});

test('en mode débogage, Laravel garde ses pages détaillées', function () {
    config(['app.debug' => true]);

    $response = $this->get('/cette-page-n-existe-pas')->assertNotFound();

    expect($response->headers->get('X-Inertia'))->toBeNull();
});
