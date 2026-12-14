<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

/** @return array<string, mixed> */
function ticketsProp(TestResponse $response): array
{
    $tickets = [];

    $response->assertInertia(function (AssertableInertia $page) use (&$tickets) {
        $page->etc();
        $tickets = $page->toArray()['props']['tickets'];
    });

    return $tickets;
}

function listUrl(Project $project, string $query = ''): string
{
    return projectRoute('teams.projects.show', $project).$query;
}

test('la liste applique chaque filtre', function () {
    [$project, , $manager, $developer] = projectWithRoles();
    $bug = Label::factory()->for($project)->create(['name' => 'Bogue']);

    Ticket::factory()->for($project)->hasAttached($bug)->create([
        'number' => 1, 'title' => 'Corriger la recherche', 'status' => TicketStatus::Done, 'priority' => TicketPriority::Urgent, 'assignee_id' => $developer->id,
    ]);
    Ticket::factory()->for($project)->create([
        'number' => 2, 'title' => 'Ajouter le menu', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Low,
    ]);
    Ticket::factory()->for($project)->create([
        'number' => 3, 'title' => 'Revoir 100% des textes', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Low, 'assignee_id' => $manager->id,
    ]);

    $total = fn (string $query): int => ticketsProp($this->actingAs($manager)->get(listUrl($project, $query))->assertOk())['total'];

    expect($total(''))->toBe(3)
        ->and($total('?status=done'))->toBe(1)
        ->and($total('?status=todo'))->toBe(2)
        ->and($total('?priority=urgent'))->toBe(1)
        ->and($total('?assignee=me'))->toBe(1)
        ->and($total('?assignee=none'))->toBe(1)
        ->and($total('?assignee='.$developer->id))->toBe(1)
        ->and($total('?label='.$bug->id))->toBe(1)
        ->and($total('?q=menu'))->toBe(1)
        ->and($total('?q='.urlencode('100%')))->toBe(1)
        ->and($total('?q=%25'))->toBe(1)
        ->and($total('?status=todo&assignee=none'))->toBe(1);
});

test('les tickets sont triés du plus récent au plus ancien et paginés', function () {
    [$project, , $manager] = projectWithRoles();
    foreach (range(1, 30) as $number) {
        Ticket::factory()->for($project)->create(['number' => $number]);
    }

    $tickets = ticketsProp($this->actingAs($manager)->get(listUrl($project)));

    expect($tickets['data'])->toHaveCount(25)
        ->and($tickets['data'][0]['number'])->toBe(30)
        ->and($tickets['total'])->toBe(30)
        ->and($tickets['next_url'])->not->toBeNull();
});

test('un filtre invalide est refusé', function () {
    [$project, , $manager] = projectWithRoles();

    $this->actingAs($manager)->from(listUrl($project))->get(listUrl($project, '?status=bogus'))->assertSessionHasErrors('status');
    $this->actingAs($manager)->from(listUrl($project))->get(listUrl($project, '?assignee=quelquun'))->assertSessionHasErrors('assignee');
});

test('le nombre de requêtes ne dépend pas du nombre de tickets', function () {
    [$project, , $manager] = projectWithRoles();
    $label = Label::factory()->for($project)->create();

    $queries = function () use ($project, $manager): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($manager)->get(listUrl($project))->assertOk();

        return count(DB::getQueryLog());
    };

    Ticket::factory()->for($project)->hasAttached($label)->count(2)->create(['assignee_id' => $manager->id]);
    $few = $queries();

    Ticket::factory()->for($project)->hasAttached($label)->count(20)->create(['assignee_id' => $manager->id]);

    expect($queries())->toBe($few);
});
