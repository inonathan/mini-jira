import { Form, Head, Link } from '@inertiajs/react';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show, store } from '@/routes/teams';

type TeamSummary = {
    name: string;
    slug: string;
    role: string;
    members_count: number;
};

export default function TeamsIndex({ teams }: { teams: TeamSummary[] }) {
    return (
        <>
            <Head title="Équipes" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow="Organisation"
                    title="Équipes"
                    description="Chaque projet appartient à une équipe. Le rôle de chaque membre vaut pour cette équipe."
                />

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    {teams.length === 0 ? (
                        <EmptyState
                            title="Aucune équipe"
                            description="Vous ne faites encore partie d’aucune équipe. Créez la vôtre ou ouvrez le lien d’une invitation."
                        />
                    ) : (
                        <ul className="grid grid-cols-1 gap-4 sm:grid-cols-[repeat(2,minmax(0,1fr))]">
                            {teams.map((team) => (
                                <li key={team.slug}>
                                    <Link
                                        href={show(team.slug)}
                                        className="block rounded-2xl border bg-card p-5 hover:border-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        <span className="block font-serif text-2xl leading-tight break-words">
                                            {team.name}
                                        </span>
                                        <span className="mt-2 block text-sm text-muted-foreground">
                                            {team.role} · {team.members_count}{' '}
                                            {team.members_count > 1
                                                ? 'membres'
                                                : 'membre'}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}

                    <section
                        aria-labelledby="new-team"
                        className="rounded-2xl border bg-card p-5"
                    >
                        <h2
                            id="new-team"
                            className="font-serif text-2xl leading-tight"
                        >
                            Créer une équipe
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Vous en serez l’administrateur.
                        </p>

                        <Form
                            {...store.form()}
                            resetOnSuccess
                            className="mt-4 grid grid-cols-1 gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid grid-cols-1 gap-2">
                                        <Label htmlFor="name">
                                            Nom de l’équipe
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            minLength={2}
                                            maxLength={60}
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <Button
                                        type="submit"
                                        size="lg"
                                        disabled={processing}
                                    >
                                        Créer l’équipe
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                </div>
            </div>
        </>
    );
}
