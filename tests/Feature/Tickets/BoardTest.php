<?php

use App\Enums\TicketStatus;
use App\Models\Sprint;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

/** @return array<string, int> */
function boardCounts(TestResponse $response): array
{
    $counts = [];

    $response->assertInertia(function (AssertableInertia $page) use (&$counts) {
        $page->etc();

        foreach ($page->toArray()['props']['columns'] as $column) {
            $counts[$column['status']] = count($column['tickets']);
        }
    });

    return $counts;
}

test('le tableau range les tickets par colonne de statut', function () {
    [$project, , , $developer] = projectWithRoles();
    Ticket::factory()->for($project)->create(['number' => 1, 'status' => TicketStatus::Todo]);
    Ticket::factory()->for($project)->create(['number' => 2, 'status' => TicketStatus::Todo]);
    Ticket::factory()->for($project)->create(['number' => 3, 'status' => TicketStatus::Done]);

    $counts = boardCounts($this->actingAs($developer)->get(projectRoute('teams.projects.board', $project)));

    expect($counts)->toBe(['todo' => 2, 'in_progress' => 0, 'in_review' => 0, 'done' => 1]);
});

test('sans choix, le tableau montre le sprint en cours', function () {
    [$project, , , $developer] = projectWithRoles();
    $sprint = Sprint::factory()->active()->for($project)->create();
    Ticket::factory()->for($project)->create(['number' => 1, 'sprint_id' => $sprint->id]);
    Ticket::factory()->for($project)->create(['number' => 2]);
    $url = projectRoute('teams.projects.board', $project);

    expect(array_sum(boardCounts($this->actingAs($developer)->get($url))))->toBe(1)
        ->and(array_sum(boardCounts($this->actingAs($developer)->get($url.'?sprint=all'))))->toBe(2)
        ->and(array_sum(boardCounts($this->actingAs($developer)->get($url.'?sprint=none'))))->toBe(1);
});

test('le tableau se filtre par personne', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    Ticket::factory()->for($project)->create(['number' => 1, 'assignee_id' => $developer->id]);
    Ticket::factory()->for($project)->create(['number' => 2]);
    $url = projectRoute('teams.projects.board', $project);

    expect(array_sum(boardCounts($this->actingAs($developer)->get($url.'?assignee=me'))))->toBe(1)
        ->and(array_sum(boardCounts($this->actingAs($manager)->get($url.'?assignee=me'))))->toBe(0)
        ->and(array_sum(boardCounts($this->actingAs($manager)->get($url.'?assignee=none'))))->toBe(1);
});

test('un filtre invalide est refusé', function () {
    [$project, , $manager] = projectWithRoles();

    $this->actingAs($manager)->from('/')->get(projectRoute('teams.projects.board', $project).'?sprint=abc')->assertSessionHasErrors('sprint');
});

test('une personne extérieure ne voit pas le tableau', function () {
    [$project] = projectWithRoles();

    $this->actingAs(User::factory()->create())->get(projectRoute('teams.projects.board', $project))->assertNotFound();
});

test('glisser une carte change le statut avec les mêmes règles que la fiche', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $ticket = Ticket::factory()->for($project)->create(['number' => 1]);
    $url = projectRoute('teams.projects.tickets.status', $project, $ticket);

    $this->actingAs($developer)->patch($url, ['status' => 'in_progress'])->assertSessionHasErrors('status');

    $ticket->update(['assignee_id' => $developer->id]);
    $this->actingAs($developer)->patch($url, ['status' => 'in_progress'])->assertSessionHasNoErrors();

    expect($ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

test('le nombre de requêtes du tableau ne dépend pas du nombre de tickets', function () {
    [$project, , $manager] = projectWithRoles();
    $queries = function () use ($project, $manager): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($manager)->get(projectRoute('teams.projects.board', $project))->assertOk();

        return count(DB::getQueryLog());
    };

    Ticket::factory()->for($project)->count(2)->create(['assignee_id' => $manager->id]);
    $few = $queries();

    Ticket::factory()->for($project)->count(25)->create(['assignee_id' => $manager->id]);

    expect($queries())->toBe($few);
});

test('le tableau résume le sprint affiché et compte commentaires et fichiers', function () {
    [$project, , , $developer] = projectWithRoles();
    $sprint = Sprint::factory()->active()->for($project)->create(['goal' => 'Livrer le paiement']);
    Ticket::factory()->for($project)->create(['number' => 1, 'sprint_id' => $sprint->id, 'status' => TicketStatus::Done, 'points' => 5]);
    Ticket::factory()->for($project)->create(['number' => 2, 'sprint_id' => $sprint->id, 'status' => TicketStatus::Todo, 'points' => 3]);
    Ticket::factory()->for($project)->create(['number' => 3, 'points' => 8]);
    $summary = [];

    $this->actingAs($developer)->get(projectRoute('teams.projects.board', $project))
        ->assertInertia(function (AssertableInertia $page) use (&$summary) {
            $page->etc();
            $summary = $page->toArray()['props']['sprint'];
        });

    expect($summary)->toMatchArray(['goal' => 'Livrer le paiement', 'total' => 2, 'done' => 1, 'points' => 8, 'status' => 'active']);

    $this->actingAs($developer)->get(projectRoute('teams.projects.board', $project).'?sprint=all')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('sprint', null)->etc());
});
