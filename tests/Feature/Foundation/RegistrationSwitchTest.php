<?php

use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Features;

/**
 * Les fonctions Fortify telles que la configuration les déclare pour une valeur de REGISTRATION_ENABLED.
 *
 * @return array<int, mixed>
 */
function fortifyFeaturesWhenRegistrationIs(?string $value): array
{
    $before = $_ENV['REGISTRATION_ENABLED'] ?? null;

    if ($value === null) {
        unset($_ENV['REGISTRATION_ENABLED']);
    } else {
        $_ENV['REGISTRATION_ENABLED'] = $value;
    }

    try {
        return (require config_path('fortify.php'))['features'];
    } finally {
        if ($before === null) {
            unset($_ENV['REGISTRATION_ENABLED']);
        } else {
            $_ENV['REGISTRATION_ENABLED'] = $before;
        }
    }
}

test('l’inscription est ouverte par défaut', function () {
    expect(fortifyFeaturesWhenRegistrationIs(null))->toContain(Features::registration());

    $this->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canRegister', true)->etc());
});

test('REGISTRATION_ENABLED=false retire la fonction d’inscription', function () {
    expect(fortifyFeaturesWhenRegistrationIs('false'))->not->toContain(Features::registration())
        ->and(fortifyFeaturesWhenRegistrationIs('0'))->not->toContain(Features::registration())
        ->and(fortifyFeaturesWhenRegistrationIs('true'))->toContain(Features::registration());
});

test('inscription fermée : les pages n’offrent plus de lien pour créer un compte', function () {
    config(['fortify.features' => [Features::resetPasswords()]]);

    $this->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canRegister', false)->etc());

    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canRegister', false)->etc());
});
