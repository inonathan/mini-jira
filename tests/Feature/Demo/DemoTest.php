<?php

use App\Actions\Demo\StartDemoSession;
use App\Enums\TeamRole;
use App\Models\Attachment;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['demo.enabled' => true]);
});

test('« Essayer la démo » ouvre un espace temporaire avec des données d’exemple', function () {
    $response = $this->post(route('demo.start'));

    $visitor = User::query()->where('name', 'Visiteur démo')->sole();
    $project = Project::query()->where('key', 'DEMO')->sole();
    $team = Team::query()->findOrFail($project->team_id);

    $response->assertRedirect(route('teams.projects.board', [$team, $project]));
    $this->assertAuthenticatedAs($visitor);

    expect($visitor->isDemo())->toBeTrue()
        ->and($visitor->demo_expires_at?->isFuture())->toBeTrue()
        ->and($visitor->memberships()->sole()->role)->toBe(TeamRole::Admin)
        ->and(Membership::query()->count())->toBe(4)
        ->and(User::query()->whereNotNull('demo_expires_at')->count())->toBe(4)
        ->and($project->tickets()->count())->toBe(16)
        ->and($project->sprints()->count())->toBe(3)
        ->and($project->labels()->count())->toBe(5)
        ->and($project->tickets()->where('assignee_id', $visitor->id)->exists())->toBeTrue();

    $this->get(route('teams.projects.board', [$team, $project]))->assertOk();
});

test('chaque visiteur reçoit son propre espace', function () {
    $first = app(StartDemoSession::class)->handle();
    $second = app(StartDemoSession::class)->handle();

    expect($first->team->id)->not->toBe($second->team->id)
        ->and($first->visitor->email)->not->toBe($second->visitor->email)
        ->and($first->team->slug)->not->toBe($second->team->slug)
        ->and(Project::query()->where('key', 'DEMO')->count())->toBe(2);
});

test('la démonstration est fermée quand elle n’est pas activée', function () {
    config(['demo.enabled' => false]);

    $this->post(route('demo.start'))->assertNotFound();

    expect(User::query()->count())->toBe(0);
});

test('une personne déjà connectée ne crée pas d’espace de démonstration', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('demo.start'))->assertRedirect(route('dashboard'));

    expect(User::query()->whereNotNull('demo_expires_at')->count())->toBe(0);
});

test('au-delà du nombre d’espaces actifs permis, la démo invite à réessayer', function () {
    config(['demo.max_live' => 1]);
    app(StartDemoSession::class)->handle();

    $this->post(route('demo.start'))->assertSessionHasErrors('demo');

    $this->assertGuest();
    expect(Project::query()->where('key', 'DEMO')->count())->toBe(1);
});

test('le compte de démonstration ne peut pas toucher à son compte ni inviter de personne', function () {
    $demo = app(StartDemoSession::class)->handle();
    $visitor = $demo->visitor;

    $this->actingAs($visitor)
        ->patch(route('profile.update'), ['name' => 'Pirate', 'email' => 'pirate@example.com'])
        ->assertRedirect();
    expect($visitor->refresh()->name)->toBe('Visiteur démo');

    $this->actingAs($visitor)->delete(route('profile.destroy'), ['password' => 'x'])->assertRedirect();
    expect(User::query()->find($visitor->id))->not->toBeNull();

    $this->actingAs($visitor)
        ->put(route('user-password.update'), ['current_password' => 'x', 'password' => 'Nouveau-mot-de-passe-1!', 'password_confirmation' => 'Nouveau-mot-de-passe-1!'])
        ->assertRedirect();

    $this->actingAs($visitor)
        ->post(route('teams.invitations.store', $demo->team), ['email' => 'quelquun@example.com', 'role' => 'developer'])
        ->assertRedirect();
    expect(Invitation::query()->count())->toBe(0);
});

test('un compte ordinaire n’est pas concerné par ces limites', function () {
    $user = User::factory()->create(['name' => 'Alice']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Alice Martin', 'email' => $user->email])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Alice Martin');
});

test('aucun courriel n’est destiné aux comptes de démonstration', function () {
    $demo = app(StartDemoSession::class)->handle();
    $ticket = $demo->project->tickets()->firstOrFail();
    $notification = new TicketAssignedNotification($ticket, $demo->visitor);
    $colleague = User::query()->where('name', 'Camille Tremblay')->sole();

    expect($notification->via($colleague))->toBe([])
        ->and($notification->via($demo->visitor))->toBe([])
        ->and($notification->via(User::factory()->create()))->toBe(['mail']);
});

test('le visiteur ne téléverse qu’un petit nombre de fichiers', function () {
    Storage::fake(Attachment::DISK);
    config(['demo.max_attachments' => 2]);

    $demo = app(StartDemoSession::class)->handle();
    $tickets = $demo->project->tickets()->orderBy('number')->limit(3)->get();

    foreach ([0, 1] as $index) {
        $this->actingAs($demo->visitor)
            ->post(projectRoute('teams.projects.tickets.attachments.store', $demo->project, $tickets[$index]), [
                'file' => UploadedFile::fake()->create("note-{$index}.pdf", 10, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($demo->visitor)
        ->post(projectRoute('teams.projects.tickets.attachments.store', $demo->project, $tickets[2]), [
            'file' => UploadedFile::fake()->create('trop.pdf', 10, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');

    expect(Attachment::query()->count())->toBe(2);
});

test('la purge supprime les espaces expirés avec leurs fichiers et laisse le reste', function () {
    Storage::fake(Attachment::DISK);

    [$realTeam] = teamWithRoles();

    $expired = app(StartDemoSession::class)->handle();
    $ticket = $expired->project->tickets()->orderBy('number')->firstOrFail();

    $this->actingAs($expired->visitor)
        ->post(projectRoute('teams.projects.tickets.attachments.store', $expired->project, $ticket), [
            'file' => UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $path = Attachment::query()->sole()->path;
    Storage::disk(Attachment::DISK)->assertExists($path);

    $this->travel(5)->hours();

    $alive = app(StartDemoSession::class)->handle();

    $this->artisan('demo:purge')->assertSuccessful();

    expect(User::withTrashed()->find($expired->visitor->id))->toBeNull()
        ->and(User::withTrashed()->whereNotNull('demo_expires_at')->count())->toBe(4)
        ->and(Team::query()->find($expired->team->id))->toBeNull()
        ->and(Project::query()->find($expired->project->id))->toBeNull()
        ->and(Attachment::query()->count())->toBe(0)
        ->and(User::withTrashed()->find($alive->visitor->id))->not->toBeNull()
        ->and(Team::query()->find($alive->team->id))->not->toBeNull()
        ->and(Team::query()->find($realTeam->id))->not->toBeNull();

    Storage::disk(Attachment::DISK)->assertMissing($path);
});

test('l’accueil propose la démo seulement quand elle est activée', function () {
    $this->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canTryDemo', true)->where('demo', null)->etc());

    config(['demo.enabled' => false]);

    $this->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canTryDemo', false)->etc());
});

test('le visiteur voit la bannière de démonstration, les autres non', function () {
    $demo = app(StartDemoSession::class)->handle();

    $this->actingAs($demo->visitor)->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('demo.expiresAt')->etc());

    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('demo', null)->etc());
});
