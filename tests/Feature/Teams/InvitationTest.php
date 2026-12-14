<?php

use App\Enums\TeamRole;
use App\Mail\TeamInvitationMail;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** Envoie une invitation et renvoie le jeton présent dans le courriel. */
function sendInvitation(string $email, string $role = 'manager'): array
{
    Mail::fake();
    [$team, $admin] = teamWithRoles();

    test()->actingAs($admin)
        ->post(route('teams.invitations.store', $team), ['email' => $email, 'role' => $role])
        ->assertSessionHasNoErrors();

    $token = '';
    Mail::assertQueued(TeamInvitationMail::class, function (TeamInvitationMail $mail) use ($email, &$token) {
        $token = $mail->token;

        return $mail->hasTo($email);
    });

    auth()->logout();

    return [$team, $token];
}

test('le courriel part en file d’attente et le jeton n’est pas stocké en clair', function () {
    [, $token] = sendInvitation('nouvelle@example.com');

    $invitation = Invitation::query()->sole();

    expect($invitation->token)->not->toBe($token)
        ->and($invitation->token)->toBe(Invitation::hashToken($token));
});

test('la personne invitée rejoint l’équipe avec le bon rôle, une seule fois', function () {
    [$team, $token] = sendInvitation('nouvelle@example.com');
    $user = User::factory()->unverified()->create(['email' => 'nouvelle@example.com']);

    $this->actingAs($user)->post(route('invitations.accept', $token))
        ->assertRedirect(route('teams.show', $team));

    expect($team->roleOf($user))->toBe(TeamRole::Manager)
        ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->actingAs($user)->post(route('invitations.accept', $token))
        ->assertSessionHasErrors('invitation');
});

test('une autre adresse ne peut pas utiliser le lien', function () {
    [$team, $token] = sendInvitation('nouvelle@example.com');
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->post(route('invitations.accept', $token))->assertForbidden();

    expect($team->roleOf($intruder))->toBeNull();
});

test('une invitation expirée est refusée', function () {
    [$team, $token] = sendInvitation('nouvelle@example.com');
    $user = User::factory()->create(['email' => 'nouvelle@example.com']);

    $this->travel(Invitation::LIFETIME_DAYS + 1)->days();

    $this->actingAs($user)->post(route('invitations.accept', $token))
        ->assertSessionHasErrors('invitation');

    expect($team->roleOf($user))->toBeNull();
});

test('un membre existant ne peut pas être invité', function () {
    Mail::fake();
    [$team, $admin, $manager] = teamWithRoles();

    $this->actingAs($admin)
        ->post(route('teams.invitations.store', $team), ['email' => strtoupper($manager->email), 'role' => 'developer'])
        ->assertSessionHasErrors('email');

    Mail::assertNothingQueued();
});

test('après la connexion, on revient sur l’invitation', function () {
    [, $token] = sendInvitation('nouvelle@example.com');
    $user = User::factory()->create(['email' => 'nouvelle@example.com']);

    $this->get(route('invitations.show', $token))->assertOk();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('invitations.show', $token));
});
