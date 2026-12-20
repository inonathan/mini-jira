<?php

namespace App\Actions\Demo;

use App\Actions\Comments\AddComment;
use App\Actions\Tickets\CreateTicket;
use App\Enums\TeamRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Crée l'espace temporaire d'un visiteur : un compte administrateur, trois collègues fictifs,
 * un projet avec sprints, étiquettes, tickets et commentaires. Rien n'est partagé entre visiteurs.
 *
 * Tous les comptes créés ici portent `demo_expires_at` : ils ne reçoivent aucun courriel
 * (voir TicketNotification::via) et `demo:purge` les supprime à l'expiration.
 */
class StartDemoSession
{
    private const VISITOR_NAME = 'Visiteur démo';

    /** @var list<array{string, string, TeamRole}> nom, identifiant dans l'adresse, rôle */
    private const COLLEAGUES = [
        ['Camille Tremblay', 'camille', TeamRole::Manager],
        ['Samuel Gagnon', 'samuel', TeamRole::Developer],
        ['Inès Roy', 'ines', TeamRole::Developer],
    ];

    /** @var list<array{string, string}> */
    private const LABELS = [
        ['Bogue', '#b42318'],
        ['Amélioration', '#1f4fc4'],
        ['Documentation', '#667085'],
        ['Sécurité', '#7a3300'],
        ['Performance', '#146c3a'],
    ];

    /**
     * Les tickets. Responsable : 0 = le visiteur, 1 à 3 = les collègues dans l'ordre de COLLEAGUES.
     * Sprint : 0 = terminé, 1 = en cours, 2 = planifié, null = backlog.
     *
     * @var list<array{title: string, status: TicketStatus, priority: TicketPriority, points: int|null, assignee: int|null, labels: list<int>, sprint: int|null, days: int, description: string|null}>
     */
    private const TICKETS = [
        ['title' => 'Mettre en place l’authentification', 'status' => TicketStatus::Done, 'priority' => TicketPriority::High, 'points' => 5, 'assignee' => 2, 'labels' => [1], 'sprint' => 0, 'days' => 30, 'description' => 'Connexion, déconnexion et réinitialisation du mot de passe.'],
        ['title' => 'Corriger le calcul de la TVA au panier', 'status' => TicketStatus::Done, 'priority' => TicketPriority::Urgent, 'points' => 3, 'assignee' => 3, 'labels' => [0], 'sprint' => 0, 'days' => 27, 'description' => "Le montant affiché ne tient pas compte de la remise.\n\nÀ faire : corriger l’ordre des calculs, puis ajouter un test."],
        ['title' => 'Documenter l’API publique', 'status' => TicketStatus::Done, 'priority' => TicketPriority::Low, 'points' => 2, 'assignee' => 1, 'labels' => [2], 'sprint' => 0, 'days' => 26, 'description' => null],
        ['title' => 'Ajouter la recherche plein texte des produits', 'status' => TicketStatus::InReview, 'priority' => TicketPriority::High, 'points' => 8, 'assignee' => 2, 'labels' => [1, 4], 'sprint' => 1, 'days' => 9, 'description' => 'Chercher dans le nom et la description, avec tolérance sur les accents.'],
        ['title' => 'Le bouton « Payer » reste grisé sur mobile', 'status' => TicketStatus::InProgress, 'priority' => TicketPriority::Urgent, 'points' => 2, 'assignee' => 0, 'labels' => [0], 'sprint' => 1, 'days' => 5, 'description' => "Constaté sur Safari mobile, pas sur ordinateur.\n\nPiste : l’événement de saisie du champ « Code postal »."],
        ['title' => 'Envoyer un courriel de confirmation de commande', 'status' => TicketStatus::InProgress, 'priority' => TicketPriority::Medium, 'points' => 5, 'assignee' => 3, 'labels' => [1], 'sprint' => 1, 'days' => 6, 'description' => null],
        ['title' => 'Optimiser le chargement de la page d’accueil', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Medium, 'points' => 3, 'assignee' => null, 'labels' => [4], 'sprint' => 1, 'days' => 4, 'description' => 'Mesurer avant et après, et noter les résultats dans le ticket.'],
        ['title' => 'Ajouter un mode sombre', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Low, 'points' => 5, 'assignee' => null, 'labels' => [1], 'sprint' => 1, 'days' => 8, 'description' => null],
        ['title' => 'Valider les téléversements d’images', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::High, 'points' => 3, 'assignee' => 0, 'labels' => [3], 'sprint' => 1, 'days' => 3, 'description' => 'Refuser les types dangereux et limiter la taille des fichiers.'],
        ['title' => 'Réduire la taille des images du catalogue', 'status' => TicketStatus::InReview, 'priority' => TicketPriority::Medium, 'points' => 3, 'assignee' => 3, 'labels' => [4], 'sprint' => 1, 'days' => 7, 'description' => null],
        ['title' => 'Exporter les commandes en CSV', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Medium, 'points' => 5, 'assignee' => null, 'labels' => [1], 'sprint' => 2, 'days' => 2, 'description' => null],
        ['title' => 'Préparer la mise en production', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::High, 'points' => 8, 'assignee' => 1, 'labels' => [2], 'sprint' => 2, 'days' => 2, 'description' => 'Liste de contrôle : sauvegardes, variables d’environnement, surveillance.'],
        ['title' => 'Limiter les tentatives de connexion', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::High, 'points' => 2, 'assignee' => null, 'labels' => [3], 'sprint' => null, 'days' => 10, 'description' => null],
        ['title' => 'Traduire les messages d’erreur', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Low, 'points' => 2, 'assignee' => null, 'labels' => [2], 'sprint' => null, 'days' => 12, 'description' => null],
        ['title' => 'Revoir la navigation au clavier', 'status' => TicketStatus::Todo, 'priority' => TicketPriority::Medium, 'points' => 3, 'assignee' => null, 'labels' => [1], 'sprint' => null, 'days' => 11, 'description' => null],
        ['title' => 'Sauvegarder la base de données chaque nuit', 'status' => TicketStatus::Done, 'priority' => TicketPriority::High, 'points' => 3, 'assignee' => 1, 'labels' => [3], 'sprint' => 0, 'days' => 25, 'description' => null],
    ];

    public function __construct(
        private readonly CreateTicket $createTicket,
        private readonly AddComment $addComment,
    ) {}

    public function handle(): DemoStart
    {
        $this->ensureRoomForAnotherVisitor();

        return DB::transaction(function (): DemoStart {
            [$visitor, $colleagues] = $this->createPeople();

            $team = Team::query()->create(['name' => 'Équipe démo', 'slug' => Team::uniqueSlug('Équipe démo')]);
            $team->addMember($visitor, TeamRole::Admin);

            foreach (self::COLLEAGUES as $index => [, , $role]) {
                $team->addMember($colleagues[$index], $role);
            }

            $project = $team->projects()->create(['key' => 'DEMO', 'name' => 'Application web']);

            $this->createTickets($project, [$visitor, ...$colleagues]);

            return new DemoStart($visitor, $team, $project);
        });
    }

    /** Le nombre d'espaces actifs est plafonné : au-delà, le visiteur est invité à réessayer plus tard. */
    private function ensureRoomForAnotherVisitor(): void
    {
        $peoplePerSandbox = 1 + count(self::COLLEAGUES);

        $live = User::query()->whereNotNull('demo_expires_at')->where('demo_expires_at', '>', now())->count();

        if (intdiv($live, $peoplePerSandbox) >= (int) config('demo.max_live')) {
            throw ValidationException::withMessages([
                'demo' => 'La démonstration est très sollicitée en ce moment. Réessayez dans quelques minutes.',
            ]);
        }
    }

    /** @return array{User, list<User>} le visiteur, puis ses collègues */
    private function createPeople(): array
    {
        $token = Str::lower(Str::random(10));
        $expiresAt = now()->addHours((int) config('demo.lifetime_hours'));
        // Personne ne connaît ce mot de passe : on entre seulement par le bouton. Un seul calcul de hachage suffit.
        $password = Hash::make(Str::random(40));

        $make = function (string $name, string $slug) use ($token, $expiresAt, $password): User {
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => "demo-{$token}-{$slug}@demo.invalid",
                'password' => $password,
                'email_verified_at' => now(),
                'demo_expires_at' => $expiresAt,
            ])->save();

            return $user;
        };

        $visitor = $make(self::VISITOR_NAME, 'visiteur');
        $colleagues = array_map(fn (array $colleague): User => $make($colleague[0], $colleague[1]), self::COLLEAGUES);

        return [$visitor, $colleagues];
    }

    /** @param  list<User>  $people le visiteur en premier */
    private function createTickets(Project $project, array $people): void
    {
        $labels = array_map(
            fn (array $label): Label => $project->labels()->create(['name' => $label[0], 'color' => $label[1]]),
            self::LABELS,
        );

        $sprints = $this->createSprints($project);
        $manager = $people[1];
        $tickets = [];

        foreach (self::TICKETS as $index => $data) {
            $assignee = $data['assignee'] === null ? null : $people[$data['assignee']];

            $ticket = $this->createTicket->handle($project, $manager, [
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority']->value,
                'points' => $data['points'],
                'assignee_id' => $assignee?->id,
                'label_ids' => array_map(fn (int $label): int => $labels[$label]->id, $data['labels']),
            ]);

            $createdAt = now()->subDays($data['days']);

            $ticket->forceFill([
                'status' => $data['status'],
                'position' => $index + 1,
                'sprint_id' => $data['sprint'] === null ? null : $sprints[$data['sprint']]->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();

            TicketEvent::query()->where('ticket_id', $ticket->id)->update(['created_at' => $createdAt]);

            if ($data['status'] !== TicketStatus::Todo) {
                $changedAt = $createdAt->addDays(1);

                TicketEvent::query()->insert([
                    'ticket_id' => $ticket->id,
                    'user_id' => $assignee?->id,
                    'type' => 'status',
                    'old_value' => TicketStatus::Todo->value,
                    'new_value' => $data['status']->value,
                    'created_at' => $changedAt,
                ]);

                $ticket->forceFill(['updated_at' => $changedAt])->save();
            }

            $tickets[$index] = $ticket;
        }

        $this->addComments($tickets, $people);
    }

    /** @return list<Sprint> terminé, en cours, planifié */
    private function createSprints(Project $project): array
    {
        return [
            $project->sprints()->create([
                'name' => 'Sprint 1', 'goal' => 'Poser les bases du site.',
                'starts_on' => now()->subDays(28)->toDateString(), 'ends_on' => now()->subDays(15)->toDateString(),
                'started_at' => now()->subDays(28), 'completed_at' => now()->subDays(14),
            ]),
            $project->sprints()->create([
                'name' => 'Sprint 2', 'goal' => 'Améliorer la recherche et la commande.',
                'starts_on' => now()->subDays(7)->toDateString(), 'ends_on' => now()->addDays(6)->toDateString(),
                'started_at' => now()->subDays(7),
            ]),
            $project->sprints()->create([
                'name' => 'Sprint 3', 'goal' => 'Préparer la mise en production.',
                'starts_on' => now()->addDays(7)->toDateString(), 'ends_on' => now()->addDays(20)->toDateString(),
            ]),
        ];
    }

    /**
     * Quelques échanges, dont des mentions du visiteur.
     *
     * @param  array<int, Ticket>  $tickets
     * @param  list<User>  $people
     */
    private function addComments(array $tickets, array $people): void
    {
        [$visitor, $camille, $samuel, $ines] = $people;

        $this->addComment->handle($tickets[4], $camille, "@[{$visitor->name}]({$visitor->id}) peux-tu regarder ? C’est reproductible sur Safari mobile.");
        $this->addComment->handle($tickets[3], $samuel, "L’index FULLTEXT est en place, prêt pour la revue. @[{$camille->name}]({$camille->id}) ça te va ?");
        $this->addComment->handle($tickets[1], $ines, 'Corrigé : la TVA est maintenant calculée après la remise.');
    }
}
