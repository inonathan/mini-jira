import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-fields';
import PageHeader from '@/components/page-header';
import ProjectCard from '@/components/project-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as teamsIndex } from '@/routes/teams';
import { store as storeProject } from '@/routes/teams/projects';

type ProjectRow = {
    key: string;
    name: string;
    team: string;
    team_name: string;
    archived: boolean;
    tickets_count: number;
    done_count: number;
    can_manage: boolean;
};

type Props = {
    projects: ProjectRow[];
    admin_teams: { slug: string; name: string }[];
};

export default function ProjectsIndex({ projects, admin_teams }: Props) {
    const [team, setTeam] = useState(admin_teams[0]?.slug ?? '');

    return (
        <>
            <Head title="Projets" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow="Organisation"
                    title="Projets"
                    description="Chaque projet appartient à une équipe. Seul un administrateur peut le créer ou l’archiver."
                />

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div>
                        {projects.length === 0 ? (
                            <EmptyState
                                title="Aucun projet"
                                description="Un administrateur doit vous ajouter à une équipe ou créer un projet."
                                action={
                                    <Button asChild>
                                        <Link href={teamsIndex()}>
                                            Voir mes équipes
                                        </Link>
                                    </Button>
                                }
                            />
                        ) : (
                            <ul className="grid grid-cols-1 gap-4 sm:grid-cols-[repeat(2,minmax(0,1fr))]">
                                {projects.map((project) => (
                                    <ProjectCard
                                        key={`${project.team}-${project.key}`}
                                        project={project}
                                        team={project.team}
                                        teamName={project.team_name}
                                        canManage={project.can_manage}
                                    />
                                ))}
                            </ul>
                        )}
                    </div>

                    {admin_teams.length > 0 && (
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
                                {...storeProject.form(team)}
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
                                        {admin_teams.length > 1 && (
                                            <div className="grid grid-cols-1 gap-2">
                                                <Label htmlFor="project-team">
                                                    Équipe
                                                </Label>
                                                <NativeSelect
                                                    id="project-team"
                                                    value={team}
                                                    onChange={(event) =>
                                                        setTeam(
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full"
                                                >
                                                    {admin_teams.map((item) => (
                                                        <option
                                                            key={item.slug}
                                                            value={item.slug}
                                                        >
                                                            {item.name}
                                                        </option>
                                                    ))}
                                                </NativeSelect>
                                            </div>
                                        )}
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
