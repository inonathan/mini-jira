<?php

namespace App\Console\Commands;

use App\Enums\TeamRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketSearch;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mesure avant/après des optimisations sur un gros volume de tickets (MySQL uniquement).
 *
 * « Avant » = chargement paresseux (N+1), index retiré, recherche LIKE.
 * « Après » = chargement anticipé, index présent, recherche FULLTEXT.
 */
class BenchmarkCommand extends Command
{
    protected $signature = 'perf:benchmark {--tickets=50000 : Nombre de tickets à créer} {--runs=7 : Répétitions par mesure} {--keep : Garder les données de test}';

    protected $description = 'Mesure les requêtes et les temps avant/après optimisation sur un gros volume de tickets';

    private const TEAM_SLUG = 'banc-d-essai';

    private const PROJECTS = 5;

    private const COMMENTS = 200;

    private const PAGE = 25;

    private const STATUS_INDEX = 'tickets_project_id_status_position_index';

    private int $queries = 0;

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Cette commande crée des dizaines de milliers de lignes : jamais en production.');

            return self::FAILURE;
        }

        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Les mesures n’ont de sens que sur MySQL (index, FULLTEXT) : lance la commande dans Docker.');

            return self::FAILURE;
        }

        $total = max(1000, (int) $this->option('tickets'));
        $runs = max(3, (int) $this->option('runs'));

        // Le « avant » repose sur le chargement paresseux, normalement interdit hors production.
        Model::preventLazyLoading(false);
        DB::listen(function (): void {
            $this->queries++;
        });

        $this->components->info("Création de {$total} tickets dans ".self::PROJECTS.' projets…');
        $this->cleanup();
        $project = $this->seed($total);

        try {
            $rows = [
                ...$this->listScenario($project, $runs),
                ...$this->boardScenario($project, $runs),
                ...$this->showScenario($project, $runs),
                ...$this->indexScenario($project, $runs),
                ...$this->searchScenario($project, $runs),
            ];
        } finally {
            if (! $this->option('keep')) {
                $this->cleanup();
            }
        }

        $this->report($rows, $total, $runs);

        return self::SUCCESS;
    }

    /** @return list<array{string, string, int, float, string}> */
    private function listScenario(Project $project, int $runs): array
    {
        $before = fn () => $this->walk(
            Ticket::query()->where('project_id', $project->id)->orderByDesc('number')->paginate(self::PAGE),
        );
        $after = fn () => $this->walk(
            Ticket::query()->where('project_id', $project->id)
                ->with(['assignee:id,name', 'sprint:id,name', 'labels:id,name,color'])
                ->orderByDesc('number')->paginate(self::PAGE),
        );

        return $this->compare('Liste des tickets (page de '.self::PAGE.')', 'N+1', 'chargement anticipé', $before, $after, $runs);
    }

    /** @return list<array{string, string, int, float, string}> */
    private function boardScenario(Project $project, int $runs): array
    {
        $before = fn () => $this->walk(
            Ticket::query()->where('project_id', $project->id)->orderBy('position')->limit(301)->get(),
            withSprint: false,
        );
        $after = fn () => $this->walk(
            Ticket::query()->where('project_id', $project->id)->with(['assignee:id,name', 'labels:id,name,color'])
                ->orderBy('position')->limit(301)->get(),
            withSprint: false,
        );

        return $this->compare('Tableau Kanban (301 cartes)', 'N+1', 'chargement anticipé', $before, $after, $runs);
    }

    /** @return list<array{string, string, int, float, string}> */
    private function showScenario(Project $project, int $runs): array
    {
        $ticket = $project->tickets()->orderBy('number')->firstOrFail();

        $before = function () use ($ticket): void {
            foreach (Comment::query()->where('ticket_id', $ticket->id)->limit(200)->get() as $comment) {
                $this->sink($comment->user?->name);
            }
        };
        $after = function () use ($ticket): void {
            foreach (Comment::query()->where('ticket_id', $ticket->id)->with('user')->limit(200)->get() as $comment) {
                $this->sink($comment->user?->name);
            }
        };

        return $this->compare('Fiche d’un ticket (200 commentaires)', 'N+1', 'chargement anticipé', $before, $after, $runs);
    }

    /** @return list<array{string, string, int, float, string}> */
    private function indexScenario(Project $project, int $runs): array
    {
        $query = fn () => Ticket::query()->where('project_id', $project->id)
            ->where('status', TicketStatus::InProgress->value)
            ->orderBy('position')->limit(self::PAGE);
        $work = fn () => $query()->get();

        $this->dropIndex();

        try {
            $without = $this->measure($work, $runs);
            $planWithout = $this->plan($query());
        } finally {
            $this->restoreIndex();
        }

        $with = $this->measure($work, $runs);
        $planWith = $this->plan($query());

        $label = 'Filtre statut + tri (index project_id, status, position)';

        return [
            [$label, 'sans index — '.$planWithout, $without['queries'], $without['ms'], '1,0×'],
            [$label, 'avec index — '.$planWith, $with['queries'], $with['ms'], $this->ratio($without['ms'], $with['ms'])],
        ];
    }

    /** @return list<array{string, string, int, float, string}> */
    private function searchScenario(Project $project, int $runs): array
    {
        if (! $this->hasFulltext()) {
            $this->components->warn('Index FULLTEXT absent : lance « php artisan migrate » puis recommence pour mesurer la recherche.');

            return [];
        }

        $rows = [];

        // Un mot courant (12 % des titres) puis un mot rare (un seul ticket du projet).
        foreach (['formulaire' => 'mot courant', '4821' => 'mot rare'] as $word => $kind) {
            $like = fn () => $project->tickets()->whereRaw("title like ? escape '!'", ['%'.$word.'%'])->count();
            $fulltext = function () use ($project, $word): int {
                $query = $project->tickets();
                TicketSearch::apply($query, (string) $word);

                return $query->count();
            };

            $before = $this->measure($like, $runs);
            $after = $this->measure($fulltext, $runs);
            $label = "Recherche « {$word} » ({$kind})";

            $rows[] = [$label, 'LIKE %mot% ('.$like().' résultats)', $before['queries'], $before['ms'], '1,0×'];
            $rows[] = [$label, 'FULLTEXT ('.$fulltext().' résultats)', $after['queries'], $after['ms'], $this->ratio($before['ms'], $after['ms'])];
        }

        return $rows;
    }

    /**
     * @param  Closure(): mixed  $before
     * @param  Closure(): mixed  $after
     * @return list<array{string, string, int, float, string}>
     */
    private function compare(string $label, string $beforeName, string $afterName, Closure $before, Closure $after, int $runs): array
    {
        $b = $this->measure($before, $runs);
        $a = $this->measure($after, $runs);

        return [
            [$label, $beforeName, $b['queries'], $b['ms'], '1,0×'],
            [$label, $afterName, $a['queries'], $a['ms'], $this->ratio($b['ms'], $a['ms'])],
        ];
    }

    /** Parcourt ce que la page affiche : sans cela le chargement paresseux ne se déclenche jamais. */
    private function walk(mixed $result, bool $withSprint = true): void
    {
        $items = $result instanceof AbstractPaginator ? $result->items() : $result;

        if (! is_iterable($items)) {
            return;
        }

        foreach ($items as $ticket) {
            if ($ticket instanceof Ticket) {
                $this->sink($ticket->assignee?->name, $withSprint ? $ticket->sprint?->name : null, $ticket->labels->pluck('name'));
            }
        }
    }

    /** Lit des valeurs sans rien en faire : suffit à déclencher le chargement paresseux. */
    private function sink(mixed ...$values): void {}

    /**
     * Médiane de plusieurs exécutions, après une exécution à vide (cache MySQL chaud).
     *
     * @param  Closure(): mixed  $work
     * @return array{queries: int, ms: float}
     */
    private function measure(Closure $work, int $runs): array
    {
        $work();

        $times = [];
        $queries = 0;

        for ($i = 0; $i < $runs; $i++) {
            $this->queries = 0;
            $start = hrtime(true);
            $work();
            $times[] = (hrtime(true) - $start) / 1e6;
            $queries = $this->queries;
        }

        sort($times);

        return ['queries' => $queries, 'ms' => round($times[intdiv(count($times), 2)], 1)];
    }

    private function ratio(float $before, float $after): string
    {
        return $after > 0 ? number_format($before / $after, 1, ',', ' ').'×' : '—';
    }

    /** @param  Builder<Ticket>  $query */
    private function plan(Builder $query): string
    {
        $row = (array) (DB::select('explain '.$query->toSql(), $query->getBindings())[0] ?? []);

        return 'index='.($row['key'] ?? 'aucun').', lignes≈'.($row['rows'] ?? '?');
    }

    private function hasFulltext(): bool
    {
        return Schema::hasIndex('tickets', 'tickets_title_fulltext');
    }

    private function dropIndex(): void
    {
        DB::statement('alter table tickets drop index '.self::STATUS_INDEX);
    }

    private function restoreIndex(): void
    {
        if (! Schema::hasIndex('tickets', self::STATUS_INDEX)) {
            DB::statement('alter table tickets add index '.self::STATUS_INDEX.' (project_id, status, position)');
        }
    }

    /** @param  list<array{string, string, int, float, string}>  $rows */
    private function report(array $rows, int $total, int $runs): void
    {
        $this->newLine();
        $this->table(['Mesure', 'Variante', 'Requêtes', 'Temps (ms)', 'Gain'], $rows);

        $this->line('--- À coller dans le README ---');
        $this->line("Mesures sur {$total} tickets (MySQL, médiane de {$runs} exécutions à chaud).");
        $this->newLine();
        $this->line('| Mesure | Variante | Requêtes | Temps (ms) | Gain |');
        $this->line('|---|---|---:|---:|---:|');

        foreach ($rows as [$label, $variant, $queries, $ms, $gain]) {
            $this->line("| {$label} | {$variant} | {$queries} | ".number_format($ms, 1, ',', ' ')." | {$gain} |");
        }
    }

    private function cleanup(): void
    {
        Team::query()->where('slug', self::TEAM_SLUG)->delete();
        User::query()->where('email', 'like', 'banc-%@minijira.test')->forceDelete();
    }

    /** Crée les données de test et renvoie le premier projet (celui qu'on mesure). */
    private function seed(int $total): Project
    {
        mt_srand(2026);
        $now = Carbon::now()->toDateTimeString();

        $users = User::factory()->count(20)->sequence(fn ($sequence) => [
            'name' => 'Banc '.($sequence->index + 1),
            'email' => 'banc-'.($sequence->index + 1).'@minijira.test',
        ])->create();

        $team = Team::query()->create(['name' => 'Banc d’essai', 'slug' => self::TEAM_SLUG]);

        foreach ($users as $index => $user) {
            $team->addMember($user, $index === 0 ? TeamRole::Admin : TeamRole::Developer);
        }

        $labelRows = [];
        $projects = [];
        $sprints = [];

        for ($p = 1; $p <= self::PROJECTS; $p++) {
            $project = Project::query()->create(['team_id' => $team->id, 'key' => "BNC{$p}", 'name' => "Banc {$p}"]);
            $projects[] = $project;

            for ($l = 1; $l <= 6; $l++) {
                $labelRows[] = ['project_id' => $project->id, 'name' => "Étiquette {$l}", 'color' => '#1f4fc4', 'created_at' => $now, 'updated_at' => $now];
            }

            for ($s = 1; $s <= 8; $s++) {
                $sprints[$project->id][] = DB::table('sprints')->insertGetId([
                    'project_id' => $project->id, 'name' => "Sprint {$s}",
                    'starts_on' => '2026-01-01', 'ends_on' => '2026-01-14', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        DB::table('labels')->insert($labelRows);
        $labelsByProject = DB::table('labels')->get(['id', 'project_id'])->groupBy('project_id')
            ->map(fn ($rows) => $rows->pluck('id')->all())->all();

        $verbs = ['Corriger', 'Ajouter', 'Améliorer', 'Revoir', 'Documenter', 'Optimiser', 'Migrer', 'Tester'];
        $subjects = ['la page de connexion', 'le formulaire de contact', 'la recherche', 'les notifications', 'le tableau de bord', 'la pagination', 'les permissions', 'le menu mobile'];
        $statuses = array_map(fn (TicketStatus $s) => $s->value, TicketStatus::cases());
        $priorities = array_map(fn (TicketPriority $p) => $p->value, TicketPriority::cases());
        $userIds = $users->pluck('id')->all();
        $perProject = intdiv($total, self::PROJECTS);

        foreach ($projects as $project) {
            $pivot = [];
            $rows = [];
            $firstId = (int) DB::table('tickets')->max('id') + 1;

            for ($n = 1; $n <= $perProject; $n++) {
                $rows[] = [
                    'project_id' => $project->id,
                    'number' => $n,
                    'title' => $verbs[mt_rand(0, 7)].' '.$subjects[mt_rand(0, 7)].' #'.$n,
                    'description' => 'Ticket de mesure.',
                    'status' => $statuses[mt_rand(0, 3)],
                    'priority' => $priorities[array_rand($priorities)],
                    'points' => mt_rand(0, 1) ? [1, 2, 3, 5, 8][mt_rand(0, 4)] : null,
                    'assignee_id' => mt_rand(0, 4) === 0 ? null : $userIds[array_rand($userIds)],
                    'reporter_id' => $userIds[array_rand($userIds)],
                    'sprint_id' => mt_rand(0, 2) === 0 ? null : $sprints[$project->id][mt_rand(0, 7)],
                    'position' => $n,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) === 1000 || $n === $perProject) {
                    DB::table('tickets')->insert($rows);
                    $rows = [];
                }
            }

            // Étiquettes : 0 à 2 par ticket, posées une fois les identifiants connus.
            $ids = DB::table('tickets')->where('project_id', $project->id)->where('id', '>=', $firstId)->pluck('id');

            foreach ($ids as $id) {
                for ($k = mt_rand(0, 2); $k > 0; $k--) {
                    $labelId = $labelsByProject[$project->id][mt_rand(0, 5)];
                    $pivot["{$id}-{$labelId}"] = ['ticket_id' => $id, 'label_id' => $labelId];
                }

                if (count($pivot) >= 2000) {
                    DB::table('ticket_label')->insert(array_values($pivot));
                    $pivot = [];
                }
            }

            if ($pivot !== []) {
                DB::table('ticket_label')->insert(array_values($pivot));
            }

            DB::table('projects')->where('id', $project->id)->update(['next_ticket_number' => $perProject + 1]);
            $this->output->write('.');
        }

        $this->newLine();

        $first = $projects[0];
        $ticket = $first->tickets()->orderBy('number')->firstOrFail();
        $comments = [];

        for ($c = 0; $c < self::COMMENTS; $c++) {
            $comments[] = ['ticket_id' => $ticket->id, 'user_id' => $userIds[$c % count($userIds)], 'body' => "Commentaire de mesure {$c}", 'created_at' => $now, 'updated_at' => $now];
        }

        DB::table('comments')->insert($comments);

        return $first;
    }
}
