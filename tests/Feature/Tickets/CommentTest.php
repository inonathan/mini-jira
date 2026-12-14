<?php

use App\Models\Comment;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CommentNotification;
use App\Notifications\MentionNotification;
use App\Support\Mentions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

function commentsUrl(Project $project, Ticket $ticket): string
{
    return projectRoute('teams.projects.tickets.comments.store', $project, $ticket);
}

test('chaque membre peut commenter, pas une personne extérieure', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    foreach ([$admin, $manager, $developer] as $member) {
        $this->actingAs($member)->post(commentsUrl($project, $ticket), ['body' => 'Bonjour'])->assertSessionHasNoErrors();
    }

    $this->actingAs(User::factory()->create())->post(commentsUrl($project, $ticket), ['body' => 'Intrus'])->assertNotFound();

    expect($ticket->comments()->count())->toBe(3);
});

test('un projet archivé n’accepte plus de commentaire', function () {
    [$team, , , $developer] = teamWithRoles();
    $project = Project::factory()->archived()->for($team)->create();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    $this->actingAs($developer)->post(commentsUrl($project, $ticket), ['body' => 'Bonjour'])->assertForbidden();
});

test('le texte du commentaire est obligatoire et limité', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    $this->actingAs($developer)->post(commentsUrl($project, $ticket), ['body' => ''])->assertSessionHasErrors('body');
    $this->actingAs($developer)->post(commentsUrl($project, $ticket), ['body' => str_repeat('a', 5001)])->assertSessionHasErrors('body');
});

test('les mentions sont enregistrées et seules les personnes mentionnées reçoivent le courriel de mention', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'assignee_id' => $developer->id, 'reporter_id' => $admin->id]);

    $this->actingAs($manager)->post(commentsUrl($project, $ticket), [
        'body' => "Voyez avec @[{$developer->name}]({$developer->id}) svp.",
    ])->assertSessionHasNoErrors();

    $comment = Comment::query()->sole();

    expect($comment->mentions()->pluck('users.id')->all())->toBe([$developer->id]);

    // La personne mentionnée reçoit la mention ; l'auteur du ticket reçoit le commentaire ; personne n'est prévenu deux fois.
    Notification::assertSentTo($developer, MentionNotification::class);
    Notification::assertNotSentTo($developer, CommentNotification::class);
    Notification::assertSentTo($admin, CommentNotification::class);
    Notification::assertNotSentTo($manager, CommentNotification::class);
    Notification::assertNotSentTo($manager, MentionNotification::class);
});

test('l’assigné est prévenu d’un commentaire, pas l’auteur du commentaire', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'assignee_id' => $developer->id]);

    $this->actingAs($developer)->post(commentsUrl($project, $ticket), ['body' => 'Note perso']);

    Notification::assertNothingSent();
});

test('on ne mentionne pas une personne qui n’est pas dans l’équipe', function () {
    [$project, , $manager] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $outsider = User::factory()->create();

    $this->actingAs($manager)->post(commentsUrl($project, $ticket), [
        'body' => "Salut @[{$outsider->name}]({$outsider->id})",
    ])->assertSessionHasErrors('body');

    expect(Comment::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

test('seul l’auteur modifie son commentaire', function () {
    [$project, $admin, , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $comment = Comment::factory()->for($ticket)->create(['user_id' => $developer->id, 'body' => 'Avant']);
    $url = projectRoute('teams.projects.tickets.comments.update', $project, $ticket, comment: $comment);

    $this->actingAs($admin)->patch($url, ['body' => 'Pris en main'])->assertForbidden();

    $this->actingAs($developer)->patch($url, ['body' => 'Après'])->assertSessionHasNoErrors();

    expect($comment->fresh()->body)->toBe('Après')
        ->and($comment->fresh()->edited_at)->not->toBeNull();
    Notification::assertNothingSent();
});

test('l’auteur et les administrateurs suppriment un commentaire', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $comment = Comment::factory()->for($ticket)->create(['user_id' => $developer->id]);
    $url = projectRoute('teams.projects.tickets.comments.destroy', $project, $ticket, comment: $comment);

    $this->actingAs($manager)->delete($url)->assertForbidden();
    expect(Comment::query()->count())->toBe(1);

    $this->actingAs($admin)->delete($url)->assertSessionHasNoErrors();
    expect(Comment::query()->count())->toBe(0);

    $own = Comment::factory()->for($ticket)->create(['user_id' => $developer->id]);
    $this->actingAs($developer)->delete(projectRoute('teams.projects.tickets.comments.destroy', $project, $ticket, comment: $own));
    expect(Comment::query()->count())->toBe(0);
});

test('un commentaire d’un autre ticket est introuvable par l’adresse de celui-ci', function () {
    [$project, $admin] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $other = Ticket::factory()->for($project)->create(['number' => 2]);
    $comment = Comment::factory()->for($other)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->patch(projectRoute('teams.projects.tickets.comments.update', $project, $ticket, comment: $comment), ['body' => 'x'])
        ->assertNotFound();
});

test('la fiche affiche les commentaires avec les droits de chacun', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    Comment::factory()->for($ticket)->create(['user_id' => $developer->id]);
    Comment::factory()->for($ticket)->create(['user_id' => $manager->id]);

    $this->actingAs($developer)->get(projectRoute('teams.projects.tickets.show', $project, $ticket))
        ->assertInertia(fn ($page) => $page
            ->has('comments', 2)
            ->where('comments.0.can_edit', true)
            ->where('comments.0.can_delete', true)
            ->where('comments.1.can_edit', false)
            ->where('comments.1.can_delete', false)
            ->where('can.interact', true)
            ->etc());
});

test('le nombre de requêtes de la fiche ne dépend pas du nombre de commentaires', function () {
    [$project, , $manager] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $queries = function () use ($project, $ticket, $manager): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($manager)->get(projectRoute('teams.projects.tickets.show', $project, $ticket))->assertOk();

        return count(DB::getQueryLog());
    };

    Comment::factory()->for($ticket)->count(2)->create();
    $few = $queries();

    Comment::factory()->for($ticket)->count(20)->create();

    expect($queries())->toBe($few);
});

test('un compte supprimé garde ses commentaires, anonymisés', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $comment = Comment::factory()->for($ticket)->create(['user_id' => $developer->id, 'body' => 'Je reste']);

    $this->actingAs($developer)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    $kept = Comment::query()->with('user')->findOrFail($comment->id);

    expect($kept->body)->toBe('Je reste')
        ->and($kept->user->name)->toBe('Utilisateur supprimé');
});

test('les mentions se lisent dans le texte', function () {
    expect(Mentions::userIds('Salut @[Alice Roy](3) et @[Théo](7), encore @[Alice Roy](3)'))->toBe([3, 7])
        ->and(Mentions::userIds('Un @simple texte'))->toBe([])
        ->and(Mentions::plain('Salut @[Alice Roy](3) !'))->toBe('Salut @Alice Roy !');
});

test('le courriel neutralise le texte des personnes', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1, 'title' => '[Cliquez](http://pirate.test)']);
    $comment = Comment::factory()->for($ticket)->create(['user_id' => $manager->id, 'body' => 'Voir [ici](http://pirate.test)']);

    $mail = (new CommentNotification($ticket, $manager, $comment))->toMail($developer);
    $lines = implode("\n", array_map(strval(...), $mail->introLines));

    expect($lines)->not->toContain('[Cliquez](')
        ->and($lines)->not->toContain('[ici](')
        ->and($lines)->toContain('\[ici\]');
});
