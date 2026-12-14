import { Link, router } from '@inertiajs/react';
import ConfirmButton from '@/components/confirm-button';
import { Button } from '@/components/ui/button';
import { percent } from '@/lib/format';
import { cn } from '@/lib/utils';
import { archive, board, restore } from '@/routes/teams/projects';

export type ProjectCardData = {
    key: string;
    name: string;
    archived: boolean;
    tickets_count: number;
    done_count: number;
};

/** Carte d'un projet : avancement, ouverture, et archivage pour un administrateur. */
export default function ProjectCard({
    project,
    team,
    teamName,
    canManage,
}: {
    project: ProjectCardData;
    team: string;
    teamName?: string;
    canManage: boolean;
}) {
    const args = { team, project: project.key };
    const progress = percent(project.done_count, project.tickets_count);

    return (
        <li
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
                        project.archived ? 'bg-muted-foreground' : 'bg-primary',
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
                    {project.archived ? 'Archivé' : 'Actif'}
                </span>
            </div>

            <div className="min-w-0">
                <h2 className="font-serif text-2xl leading-tight break-words">
                    {project.name}
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    {teamName ? `${teamName} · ` : ''}
                    {project.done_count} / {project.tickets_count}{' '}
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
                        project.archived ? 'bg-muted-foreground' : 'bg-primary',
                    )}
                    style={{ width: `${progress}%` }}
                />
            </div>

            <div className="mt-auto flex flex-wrap gap-2 pt-1">
                <Button asChild variant="outline">
                    <Link href={board(args)}>Ouvrir</Link>
                </Button>
                {canManage &&
                    (project.archived ? (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.delete(restore.url(args), {
                                    preserveScroll: true,
                                })
                            }
                        >
                            Restaurer
                        </Button>
                    ) : (
                        <ConfirmButton
                            trigger={
                                <Button variant="outline">Archiver</Button>
                            }
                            title={`Archiver ${project.name} ?`}
                            description="Les tickets passent en lecture seule jusqu’à la restauration."
                            confirmLabel="Archiver"
                            onConfirm={() =>
                                router.post(
                                    archive.url(args),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        />
                    ))}
            </div>
        </li>
    );
}
