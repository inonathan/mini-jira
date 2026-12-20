<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('les pages portent les en-têtes de sécurité', function () {
    $this->get(route('login'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy')
        ->assertHeaderMissing('Content-Security-Policy');
});

test('en production la politique CSP et HSTS sont envoyées', function () {
    app()->detectEnvironment(fn () => 'production');

    $response = $this->get(route('login'));

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("'sha256-StEaX+se6YS7pqjzrzMIA0KaX9zF/8zAhvQXZAe5epY='")
        ->toContain("'sha256-iC2UiP4u9ZpZ8bDLE4YV3TQlALHa11ck4kZpcjusKjc='")
        ->and($response->headers->get('Strict-Transport-Security'))->toContain('max-age=');
});

test('un mot de passe trop faible est refusé à l’inscription', function (string $password) {
    $this->post(route('register.store'), [
        'name' => 'Test', 'email' => 'test@example.com',
        'password' => $password, 'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
})->with([
    'trop court' => 'Ab1!xyz',
    'sans symbole' => 'MotDePasseSolide42',
    'sans chiffre' => 'Mot-de-passe-solide!',
    'sans majuscule' => 'mot-de-passe-42!x',
    'sans minuscule' => 'MOT-DE-PASSE-42!X',
    'classique' => 'password',
]);

test('un mot de passe solide est accepté et stocké haché', function () {
    $this->post(route('register.store'), [
        'name' => 'Test', 'email' => 'test@example.com',
        'password' => 'Mot-de-passe-42!x', 'password_confirmation' => 'Mot-de-passe-42!x',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect($user->password)->not->toBe('Mot-de-passe-42!x')
        ->and(Hash::check('Mot-de-passe-42!x', $user->password))->toBeTrue();
});

test('le changement de mot de passe applique la même règle', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('security.edit'))->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasErrors('password');
});

test('la connexion est limitée après cinq échecs', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $ignored) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'mauvais']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertStatus(429);
    $this->assertGuest();
});

test('les formulaires publics sont limités par adresse IP', function () {
    foreach (range(1, 10) as $ignored) {
        $this->post(route('password.email'), ['email' => 'inconnu@example.com']);
    }

    $this->post(route('password.email'), ['email' => 'inconnu@example.com'])->assertStatus(429);
});
