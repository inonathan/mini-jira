<?php

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(Attachment::DISK);
    Notification::fake();
});

function pdf(string $name = 'rapport.pdf', int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
}

function attachUrl(Project $project, Ticket $ticket): string
{
    return projectRoute('teams.projects.tickets.attachments.store', $project, $ticket);
}

test('un membre joint un fichier : stocké sous un nom aléatoire, avec trace dans l’historique', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    $this->actingAs($developer)->post(attachUrl($project, $ticket), ['file' => pdf('Mon rapport final.pdf')])->assertSessionHasNoErrors();

    $attachment = Attachment::query()->sole();

    expect($attachment->original_name)->toBe('Mon rapport final.pdf')
        ->and($attachment->path)->toStartWith("tickets/{$ticket->id}/")
        ->and($attachment->path)->not->toContain('rapport')
        ->and($attachment->user_id)->toBe($developer->id)
        ->and($ticket->events()->where('type', 'attachment_added')->sole()->new_value)->toBe('Mon rapport final.pdf');
    Storage::disk(Attachment::DISK)->assertExists($attachment->path);
});

test('les types dangereux, trop gros ou trop nombreux sont refusés', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    foreach (['virus.exe', 'page.html', 'image.svg', 'script.php'] as $name) {
        $this->actingAs($developer)->post(attachUrl($project, $ticket), ['file' => UploadedFile::fake()->create($name, 10)])
            ->assertSessionHasErrors('file');
    }

    $this->actingAs($developer)->post(attachUrl($project, $ticket), ['file' => pdf('gros.pdf', Attachment::MAX_KILOBYTES + 1)])
        ->assertSessionHasErrors('file');

    expect(Attachment::query()->count())->toBe(0);

    Attachment::factory()->for($ticket)->count(Attachment::MAX_PER_TICKET)->create();

    $this->actingAs($developer)->post(attachUrl($project, $ticket), ['file' => pdf()])->assertSessionHasErrors('file');
    expect(Attachment::query()->count())->toBe(Attachment::MAX_PER_TICKET);
});

test('le fichier est obligatoire', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    $this->actingAs($developer)->post(attachUrl($project, $ticket), [])->assertSessionHasErrors('file');
});

test('une personne extérieure ne joint rien, un projet archivé non plus', function () {
    [$project] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);

    $this->actingAs(User::factory()->create())->post(attachUrl($project, $ticket), ['file' => pdf()])->assertNotFound();

    [$team, , , $developer] = teamWithRoles();
    $archived = Project::factory()->archived()->for($team)->create();
    $archivedTicket = Ticket::factory()->for($archived)->create(['number' => 1]);

    $this->actingAs($developer)->post(attachUrl($archived, $archivedTicket), ['file' => pdf()])->assertForbidden();
});

test('le téléchargement vérifie les droits et ne s’affiche jamais dans la page', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $this->actingAs($developer)->post(attachUrl($project, $ticket), ['file' => pdf('plan.pdf')]);
    $attachment = Attachment::query()->sole();
    $url = projectRoute('teams.projects.tickets.attachments.show', $project, $ticket, attachment: $attachment);

    $response = $this->actingAs($developer)->get($url)->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('plan.pdf')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Type'))->toBe('application/octet-stream');

    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
});

test('un fichier d’un autre ticket ou d’une autre équipe est introuvable', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $other = Ticket::factory()->for($project)->create(['number' => 2]);
    $attachment = Attachment::factory()->for($other)->create();

    $this->actingAs($developer)
        ->get(projectRoute('teams.projects.tickets.attachments.show', $project, $ticket, attachment: $attachment))
        ->assertNotFound();
});

test('un fichier absent du stockage répond 404', function () {
    [$project, , , $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $attachment = Attachment::factory()->for($ticket)->create();

    $this->actingAs($developer)
        ->get(projectRoute('teams.projects.tickets.attachments.show', $project, $ticket, attachment: $attachment))
        ->assertNotFound();
});

test('la personne qui a joint le fichier et les administrateurs le retirent', function () {
    [$project, $admin, $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $this->actingAs($developer)->post(attachUrl($project, $ticket), ['file' => pdf()]);
    $attachment = Attachment::query()->sole();
    $path = $attachment->path;
    $url = projectRoute('teams.projects.tickets.attachments.destroy', $project, $ticket, attachment: $attachment);

    $this->actingAs($manager)->delete($url)->assertForbidden();
    Storage::disk(Attachment::DISK)->assertExists($path);

    $this->actingAs($admin)->delete($url)->assertSessionHasNoErrors();

    expect(Attachment::query()->count())->toBe(0)
        ->and($ticket->events()->where('type', 'attachment_removed')->count())->toBe(1);
    Storage::disk(Attachment::DISK)->assertMissing($path);
});

test('la fiche liste les fichiers avec les droits de chacun', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    Attachment::factory()->for($ticket)->create(['user_id' => $developer->id]);
    Attachment::factory()->for($ticket)->create(['user_id' => $manager->id]);

    $this->actingAs($developer)->get(projectRoute('teams.projects.tickets.show', $project, $ticket))
        ->assertInertia(fn ($page) => $page
            ->has('attachments', 2)
            ->where('attachments.0.can_delete', true)
            ->where('attachments.1.can_delete', false)
            ->etc());
});

test('assigner un ticket prévient la personne par courriel, sauf si on se l’assigne', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $url = projectRoute('teams.projects.tickets.assignee', $project, $ticket);

    $this->actingAs($manager)->patch($url, ['assignee_id' => $manager->id]);
    Notification::assertNothingSent();

    $this->actingAs($manager)->patch($url, ['assignee_id' => $developer->id]);
    Notification::assertSentTo($developer, TicketAssignedNotification::class);
});

test('créer un ticket assigné prévient l’assigné', function () {
    [$project, , $manager, $developer] = projectWithRoles();

    $this->actingAs($manager)->post(projectRoute('teams.projects.tickets.store', $project), [
        'title' => 'Corriger la page', 'priority' => 'low', 'assignee_id' => $developer->id,
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo($developer, TicketAssignedNotification::class);
});
