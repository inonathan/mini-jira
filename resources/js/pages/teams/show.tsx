import { Form, Head } from '@inertiajs/react';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import ProjectCard, { type ProjectCardData } from '@/components/project-card';
import TeamNav from '@/components/team-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store as storeProject } from '@/routes/teams/projects';

type Props = {
    team: { name: string; slug: string };
    role: string | null;
    members_count: number;
    projects: ProjectCardData[];
    can: { manage: boolean };
};

/** Le dossier d'une équipe : on y choisit le projet dans lequel travailler. */
export default function TeamShow({
    team,
    role,
    members_count,
    projects,
    can,
}: Props) {
    return (
        <>
            <Head title={team.name} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow="Équipe"
                    title={team.name}
                    description={`${role ?? 'Membre'} · ${members_count} ${members_count > 1 ? 'membres' : 'membre'}. Choisissez le projet dans lequel travailler.`}
                />

                <TeamNav team={team.slug} current="projects" />

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    {projects.length === 0 ? (
                        <EmptyState
                            title="Aucun projet"
                            description={
                                can.manage
                                    ? 'Créez le premier projet de l’équipe.'
                                    : 'Un administrateur doit créer un projet dans cette équipe.'
                            }
                        />
                    ) : (
                        <ul className="grid grid-cols-1 gap-4 sm:grid-cols-[repeat(2,minmax(0,1fr))]">
                            {projects.map((project) => (
                                <ProjectCard
                                    key={project.key}
                                    project={project}
                                    team={team.slug}
                                    canManage={can.manage}
                                />
                            ))}
                        </ul>
                    )}

                    {can.manage && (
                        <section
                            aria-labelledby="new-project"
                            className="rounded-2xl border bg-card p-5"
                        >
                            <h2
                                id="new-project"
                                className="font-serif text-2xl leading-tight"
                            >
                                Nouveau projet
                            </h2>

                            <Form
                                {...storeProject.form(team.slug)}
                                resetOnSuccess
                                className="mt-4 grid grid-cols-1 gap-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="project-name">
                                                Nom
                                            </Label>
                                            <Input
                                                id="project-name"
                                                name="name"
                                                required
                                                minLength={2}
                                                maxLength={60}
                                                placeholder="Nom du projet"
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="project-key">
                                                Clé
                                            </Label>
                                            <Input
                                                id="project-key"
                                                name="key"
                                                required
                                                maxLength={5}
                                                placeholder="ATL"
                                                className="uppercase"
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                2 à 5 lettres, sert à numéroter
                                                les tickets.
                                            </p>
                                            <InputError message={errors.key} />
                                        </div>
                                        <Button
                                            type="submit"
                                            size="lg"
                                            disabled={processing}
                                        >
                                            Créer le projet
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}
