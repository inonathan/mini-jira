import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmButton from '@/components/confirm-button';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-fields';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { percent } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as teamsIndex } from '@/routes/teams';
import {
    archive,
    board,
    restore,
    store as storeProject,
} from '@/routes/teams/projects';

type ProjectCard = {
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
    projects: ProjectCard[];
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
                                {projects.map((project) => {
                                    const args = {
                                        team: project.team,
                                        project: project.key,
                                    };
                                    const progress = percent(
                                        project.done_count,
                                        project.tickets_count,
                                    );

                                    return (
                                        <li
                                            key={`${project.team}-${project.key}`}
                                            className={cn(
                                                'flex flex-col gap-3 rounded-2xl border border-t-4 bg-card p-5',
                                                project.archived
                                                    ? 'border-t-muted-foreground'
                                                    : 'border-t-primary',
                                            )}
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <span
                                                    className={cn(
                                                        'flex size-11 items-center justify-center rounded-xl font-mono text-xs font-medium text-white',
                                                        project.archived
                                                            ? 'bg-muted-foreground'
                                                            : 'bg-primary',
                                                    )}
                                                >
                                                    {project.key}
                                                </span>
                                                <span
                                                    className={cn(
                                                        'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                        project.archived
                                                            ? 'bg-secondary text-secondary-foreground'
                                                            : 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
                                                    )}
                                                >
                                                    {project.archived
                                                        ? 'Archivé'
                                                        : 'Actif'}
                                                </span>
                                            </div>

                                            <div className="min-w-0">
                                                <h2 className="font-serif text-2xl leading-tight break-words">
                                                    {project.name}
                                                </h2>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {project.team_name} ·{' '}
                                                    {project.done_count} /{' '}
                                                    {project.tickets_count}{' '}
                                                    {project.tickets_count > 1
                                                        ? 'tickets terminés'
                                                        : 'ticket terminé'}
                                                </p>
                                            </div>

                                            <div
                                                role="progressbar"
                                                aria-label={`Avancement de ${project.name}`}
                                                aria-valuemin={0}
                                                aria-valuemax={100}
                                                aria-valuenow={progress}
                                                className="h-1.5 overflow-hidden rounded-full bg-secondary"
                                            >
                                                <div
                                                    className={cn(
                                                        'h-full rounded-full',
                                                        project.archived
                                                            ? 'bg-muted-foreground'
                                                            : 'bg-primary',
                                                    )}
                                                    style={{
                                                        width: `${progress}%`,
                                                    }}
                                                />
                                            </div>

                                            <div className="mt-auto flex flex-wrap gap-2 pt-1">
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                >
                                                    <Link href={board(args)}>
                                                        Ouvrir
                                                    </Link>
                                                </Button>
                                                {project.can_manage &&
                                                    (project.archived ? (
                                                        <Button
                                                            variant="outline"
                                                            onClick={() =>
                                                                router.delete(
                                                                    restore.url(
                                                                        args,
                                                                    ),
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Restaurer
                                                        </Button>
                                                    ) : (
                                                        <ConfirmButton
                                                            trigger={
                                                                <Button variant="outline">
                                                                    Archiver
                                                                </Button>
                                                            }
                                                            title={`Archiver ${project.name} ?`}
                                                            description="Les tickets passent en lecture seule jusqu’à la restauration."
                                                            confirmLabel="Archiver"
                                                            onConfirm={() =>
                                                                router.post(
                                                                    archive.url(
                                                                        args,
                                                                    ),
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                    ))}
                                            </div>
                                        </li>
                                    );
                                })}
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
