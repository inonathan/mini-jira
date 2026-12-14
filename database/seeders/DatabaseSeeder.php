<?php

namespace Database\Seeders;

use App\Enums\TeamRole;
use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    private const USER_COUNT = 50;

    /**
     * Données de démonstration pour le développement local uniquement :
     * 50 comptes répartis dans 3 équipes, plus des invitations dans différents états. On peut relancer la commande :
     * les comptes existants sont conservés et les comptes en trop sont supprimés.
     * Mot de passe de tous les comptes : celui de UserFactory.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->removeSurplusUsers();

        $faker = fake('fr_CA');

        $users = collect([
            ['Camille Martin', 'camille@minijira.test'],
            ['Youssef Benali', 'youssef@minijira.test'],
            ['Alice Roy', 'alice@minijira.test'],
            ['Théo Gagnon', 'theo@minijira.test'],
        ]);

        for ($i = $users->count() + 1; $i <= self::USER_COUNT; $i++) {
            $users->push([$faker->name(), sprintf('membre%02d@minijira.test', $i)]);
        }

        $users = $users->map(fn (array $row) => User::query()->where('email', $row[1])->first()
            ?? User::factory()->create(['name' => $row[0], 'email' => $row[1]]));

        // Atelier : les 4 comptes nommés, puis les 30 premiers.
        $this->fill('Atelier', 'atelier', $users->slice(0, 30)->values(), admin: 0, managers: [1, 6, 11, 16, 21, 26]);

        // Plateforme : Youssef y est administrateur, Camille simple développeuse.
        $this->fill('Plateforme', 'plateforme', $users->slice(1, 25)->values(), admin: 0, managers: [3, 9, 15]);

        // Mobile : petite équipe, Alice gestionnaire.
        $this->fill('Mobile', 'mobile', $users->slice(20, 12)->values(), admin: 4, managers: [0]);

        $this->seedInvitations();

        $this->call(TicketSeeder::class);
    }

    /**
     * Quatre invitations d'Atelier pour essayer chaque cas. Les liens sont
     * affichés dans la console : le jeton n'est jamais stocké en clair.
     */
    private function seedInvitations(): void
    {
        $team = Team::query()->where('slug', 'atelier')->firstOrFail();

        $cases = [
            ['nouveau.gestionnaire@minijira.test', TeamRole::Manager, now()->addDays(7), null, 'invitation-valide'],
            ['nouveau.developpeur@minijira.test', TeamRole::Developer, now()->addDays(3), null, 'invitation-bientot-expiree'],
            ['ancien.contact@minijira.test', TeamRole::Developer, now()->subDays(2), null, 'invitation-expiree'],
            ['deja.accepte@minijira.test', TeamRole::Developer, now()->addDays(5), now()->subDay(), 'invitation-utilisee'],
        ];

        foreach ($cases as [$email, $role, $expiresAt, $acceptedAt, $token]) {
            $team->invitations()->updateOrCreate(['email' => $email], [
                'role' => $role,
                'token' => Invitation::hashToken($token),
                'expires_at' => $expiresAt,
                'accepted_at' => $acceptedAt,
            ]);

            $this->command?->info("{$email} : ".url("/invitations/{$token}"));
        }
    }

    /** Supprime les comptes `membreNN@` au-delà du nombre voulu. */
    private function removeSurplusUsers(): void
    {
        User::withTrashed()
            ->where('email', 'like', 'membre%@minijira.test')
            ->get()
            ->filter(fn (User $user) => (int) substr($user->email, 6, 2) > self::USER_COUNT)
            ->each(fn (User $user) => $user->forceDelete());
    }

    /**
     * @param  Collection<int, User>  $members
     * @param  list<int>  $managers  positions des gestionnaires dans la liste
     */
    private function fill(string $name, string $slug, $members, int $admin, array $managers): void
    {
        $team = Team::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);

        foreach ($members as $position => $user) {
            if ($team->roleOf($user) !== null) {
                continue;
            }

            $team->addMember($user, match (true) {
                $position === $admin => TeamRole::Admin,
                in_array($position, $managers, true) => TeamRole::Manager,
                default => TeamRole::Developer,
            });
        }
    }
}
