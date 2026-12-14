<?php

namespace Database\Seeders;

use App\Actions\Tickets\CreateTicket;
use App\Enums\TeamRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Label;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketEvent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class TicketSeeder extends Seeder
{
    /** @var list<array{string, string, string, int}> équipe, clé, nom, nombre de tickets */
    private const PROJECTS = [
        ['atelier', 'WEB', 'Site web', 55],
        ['atelier', 'DSG', 'Système de design', 25],
        ['plateforme', 'API', 'API publique', 45],
        ['mobile', 'APP', 'Application mobile', 25],
    ];

    /** @var list<array{string, string}> */
    private const LABELS = [
        ['Bogue', '#b42318'],
        ['Amélioration', '#1f4fc4'],
        ['Documentation', '#667085'],
        ['Sécurité', '#7a3300'],
        ['Performance', '#146c3a'],
    ];

    private const VERBS = ['Corriger', 'Ajouter', 'Améliorer', 'Revoir', 'Documenter', 'Optimiser', 'Migrer', 'Tester', 'Simplifier', 'Retirer'];

    private const SUBJECTS = [
        'la page de connexion', 'le formulaire de contact', 'la recherche', 'les notifications', 'le tableau de bord',
        'la pagination', 'le menu mobile', 'les permissions', 'l’export CSV', 'le chargement des images',
        'la validation des champs', 'les messages d’erreur', 'le mode sombre', 'la page de profil',
        'les courriels de bienvenue', 'le cache des requêtes', 'la liste des équipes', 'la navigation au clavier',
    ];

    private const DESCRIPTIONS = [
        "Le comportement actuel prête à confusion.\n\nÀ faire : reproduire le cas, corriger, puis ajouter un test.",
        'Demandé par plusieurs personnes de l’équipe. Garder le changement le plus simple possible.',
        "Voir la discussion de la dernière rétrospective.\n\nCritère de fin : la page reste utilisable au clavier et sur mobile.",
        'Mesurer avant et après la modification, et noter les résultats dans le ticket.',
        '',
    ];

    /**
     * 150 tickets répartis dans 4 projets, avec étiquettes et historique.
     * Un projet qui a déjà des tickets est laissé tel quel.
     */
    public function run(CreateTicket $createTicket): void
    {
        // Les données de démonstration n'envoient aucun courriel.
        Notification::fake();

        $faker = fake('fr_CA');
        $faker->seed(2026);

        foreach (self::PROJECTS as [$slug, $key, $name, $count]) {
            $team = Team::query()->where('slug', $slug)->first();

            if ($team === null) {
                continue;
            }

            $project = Project::query()->firstOrCreate(['team_id' => $team->id, 'key' => $key], ['name' => $name]);

            if ($project->tickets()->exists()) {
                continue;
            }

            $labels = collect(self::LABELS)->map(fn (array $label) => Label::query()->create([
                'project_id' => $project->id, 'name' => $label[0], 'color' => $label[1],
            ]));

            $memberships = Membership::query()->where('team_id', $team->id)->with('user')->get();
            $people = $memberships->pluck('user');
            $reporters = $memberships->whereIn('role', [TeamRole::Admin, TeamRole::Manager])->pluck('user')->values();

            for ($i = 0; $i < $count; $i++) {
                $createdAt = Carbon::now()->subDays($faker->numberBetween(1, 60))->subMinutes($faker->numberBetween(0, 1400));
                $status = $faker->randomElement([
                    TicketStatus::Todo, TicketStatus::Todo, TicketStatus::Todo,
                    TicketStatus::InProgress, TicketStatus::InProgress,
                    TicketStatus::InReview, TicketStatus::Done, TicketStatus::Done, TicketStatus::Done,
                ]);
                $assignee = $status === TicketStatus::InProgress || $faker->boolean(60) ? $people->random() : null;

                $ticket = $createTicket->handle($project, $reporters->random(), [
                    'title' => $faker->randomElement(self::VERBS).' '.$faker->randomElement(self::SUBJECTS),
                    'description' => $faker->randomElement(self::DESCRIPTIONS) ?: null,
                    'priority' => $faker->randomElement([
                        TicketPriority::Low, TicketPriority::Medium, TicketPriority::Medium,
                        TicketPriority::High, TicketPriority::Urgent,
                    ])->value,
                    'points' => $faker->randomElement([null, 1, 2, 3, 5, 8, 13]),
                    'assignee_id' => $assignee?->id,
                    'label_ids' => array_values(array_map(fn (Label $label): int => $label->id, $labels->random($faker->numberBetween(0, 2))->all())),
                ]);

                $ticket->forceFill(['status' => $status, 'position' => $i + 1, 'created_at' => $createdAt, 'updated_at' => $createdAt])->save();

                TicketEvent::query()->where('ticket_id', $ticket->id)->update(['created_at' => $createdAt]);

                if ($status !== TicketStatus::Todo) {
                    $changedAt = $createdAt->copy()->addHours($faker->numberBetween(1, 72));
                    TicketEvent::query()->insert([
                        'ticket_id' => $ticket->id,
                        'user_id' => $assignee?->id,
                        'type' => 'status',
                        'old_value' => TicketStatus::Todo->value,
                        'new_value' => $status->value,
                        'created_at' => $changedAt,
                    ]);
                    $ticket->forceFill(['updated_at' => $changedAt])->save();
                }
            }
        }

        $this->seedSprints();
        $this->seedComments();
    }

    /**
     * Pour chaque projet sans sprint : un sprint terminé, un sprint en cours et un sprint planifié.
     * Le reste des tickets forme le backlog.
     */
    private function seedSprints(): void
    {
        foreach (Project::query()->whereIn('key', array_column(self::PROJECTS, 1))->get() as $project) {
            if ($project->sprints()->exists()) {
                continue;
            }

            $past = $project->sprints()->create([
                'name' => 'Sprint 1', 'goal' => 'Poser les bases et corriger les bogues connus.',
                'starts_on' => now()->subDays(28)->toDateString(), 'ends_on' => now()->subDays(15)->toDateString(),
                'started_at' => now()->subDays(28), 'completed_at' => now()->subDays(14),
            ]);
            $current = $project->sprints()->create([
                'name' => 'Sprint 2', 'goal' => 'Améliorer la recherche et les notifications.',
                'starts_on' => now()->subDays(7)->toDateString(), 'ends_on' => now()->addDays(6)->toDateString(),
                'started_at' => now()->subDays(7),
            ]);
            $next = $project->sprints()->create([
                'name' => 'Sprint 3', 'goal' => 'Préparer la mise en production.',
                'starts_on' => now()->addDays(7)->toDateString(), 'ends_on' => now()->addDays(20)->toDateString(),
            ]);

            $tickets = $project->tickets()->orderBy('number')->get();

            foreach ($tickets as $index => $ticket) {
                $sprintId = match (true) {
                    $ticket->status === TicketStatus::Done && $index % 2 === 0 => $past->id,
                    $ticket->status === TicketStatus::InProgress || $ticket->status === TicketStatus::InReview => $current->id,
                    $ticket->status === TicketStatus::Todo && $index % 3 === 0 => $current->id,
                    $ticket->status === TicketStatus::Todo && $index % 3 === 1 => $next->id,
                    default => null,
                };

                if ($sprintId !== null) {
                    Ticket::query()->whereKey($ticket->id)->update(['sprint_id' => $sprintId]);
                }
            }
        }
    }

    /** @var list<string> */
    private const COMMENTS = [
        'Je regarde ça cet après-midi.',
        'Reproduit sur mobile aussi, je joins une capture dans le prochain message.',
        'On peut le faire en deux temps : d’abord la correction, ensuite le test.',
        'Validé de mon côté, prêt pour la revue.',
        'Attention : ça touche aussi la page de profil.',
    ];

    /** Quelques commentaires (dont des mentions) sur un ticket sur quatre, sans courriel. */
    private function seedComments(): void
    {
        foreach (Project::query()->whereIn('key', array_column(self::PROJECTS, 1))->get() as $project) {
            if (Comment::query()->whereIn('ticket_id', $project->tickets()->select('id'))->exists()) {
                continue;
            }

            $members = Membership::query()->where('team_id', $project->team_id)->with('user')->get()->pluck('user')->values();

            if ($members->count() < 2) {
                continue;
            }

            foreach ($project->tickets()->orderBy('number')->get() as $index => $ticket) {
                if ($index % 4 !== 0) {
                    continue;
                }

                $author = $members[$index % $members->count()];
                $other = $members[($index + 1) % $members->count()];

                $first = Comment::query()->create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $author->id,
                    'body' => self::COMMENTS[$index % count(self::COMMENTS)],
                    'created_at' => $ticket->created_at?->copy()->addHours(2),
                    'updated_at' => $ticket->created_at?->copy()->addHours(2),
                ]);

                $second = Comment::query()->create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $other->id,
                    'body' => "@[{$author->name}]({$author->id}) ".self::COMMENTS[($index + 2) % count(self::COMMENTS)],
                    'created_at' => $ticket->created_at?->copy()->addHours(5),
                    'updated_at' => $ticket->created_at?->copy()->addHours(5),
                ]);
                $second->mentions()->sync([$author->id]);
                unset($first);
            }
        }
    }
}
