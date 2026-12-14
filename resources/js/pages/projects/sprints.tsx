import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import ConfirmButton from '@/components/confirm-button';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dateRange } from '@/lib/format';
import { board } from '@/routes/teams/projects';
import {
    complete,
    destroy as destroySprint,
    start,
    store as storeSprint,
} from '@/routes/teams/projects/sprints';
import type { ProjectRef, TeamRef } from '@/types/tickets';

type SprintData = {
    id: number;
    name: string;
    goal: string | null;
    starts_on: string;
    ends_on: string;
    status: string;
    status_label: string;
    tickets_count: number;
    done_count: number;
    points_total: number;
};

type Props = {
    team: TeamRef;
    project: ProjectRef;
    sprints: SprintData[];
    backlog_count: number;
    can: { manage: boolean };
};

const pill =
    'inline-flex rounded-full bg-secondary px-2.5 py-0.5 text-xs font-semibold text-secondary-foreground';

export default function ProjectSprints({
    team,
    project,
    sprints,
    backlog_count,
    can,
}: Props) {
    const { errors } = usePage().props;
    const args = { team: team.slug, project: project.key };

    const active = sprints.find((sprint) => sprint.status === 'active');
    const others = sprints.filter((sprint) => sprint.status !== 'active');
    const unfinished = active ? active.tickets_count - active.done_count : 0;
    const canPlan = can.manage && !project.archived;

    const act = (name: 'start' | 'complete', sprint: number) => {
        const route = name === 'start' ? start : complete;

        router.post(
            route.url({ ...args, sprint }),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={`Sprints de ${project.name}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={`Projet · ${project.key}`}
                    title="Sprints"
                    description="Un seul sprint actif par projet. À la clôture, les tickets non terminés retournent au backlog."
                    actions={
                        canPlan && (
                            <Button asChild size="lg">
                                <a href="#planifier">Nouveau sprint</a>
                            </Button>
                        )
                    }
                />

                {errors.sprint && (
                    <p
                        role="alert"
                        className="rounded-xl border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
                    >
                        {errors.sprint}
                    </p>
                )}

                {active && (
                    <section
                        aria-label="Sprint actif"
                        className="flex flex-wrap items-center justify-between gap-6 rounded-3xl bg-primary p-6 text-primary-foreground"
                    >
                        <div className="min-w-0 space-y-2">
                            <span className="inline-flex rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-primary">
                                Actif
                            </span>
                            <h2 className="font-serif text-4xl leading-none break-words">
                                {active.name}
                            </h2>
                            <p className="text-sm text-primary-foreground/85">
                                {dateRange(active.starts_on, active.ends_on)}
                                {active.goal ? ` · ${active.goal}` : ''}
                            </p>
                        </div>
                        <dl className="flex gap-6">
                            {[
                                ['Tickets', active.tickets_count],
                                ['Terminés', active.done_count],
                                ['Points', active.points_total],
                            ].map(([label, value]) => (
                                <div key={label} className="text-center">
                                    <dd className="font-serif text-3xl leading-none">
                                        {value}
                                    </dd>
                                    <dt className="mt-1 font-mono text-[10px] tracking-[0.14em] uppercase">
                                        {label}
                                    </dt>
                                </div>
                            ))}
                        </dl>
                    </section>
                )}

                {others.length > 0 ? (
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full min-w-[40rem] text-left text-sm">
                            <caption className="sr-only">
                                Sprints planifiés et clôturés
                            </caption>
                            <thead className="border-b font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-5 py-3.5 font-normal">
                                        Sprint
                                    </th>
                                    <th className="px-3 py-3.5 font-normal">
                                        Objectif
                                    </th>
                                    <th className="px-3 py-3.5 font-normal">
                                        Statut
                                    </th>
                                    <th className="px-3 py-3.5 font-normal">
                                        Points
                                    </th>
                                    <th className="px-5 py-3.5 font-normal">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {others.map((sprint) => (
                                    <tr key={sprint.id}>
                                        <td className="px-5 py-3.5">
                                            <span className="block font-medium">
                                                {sprint.name}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {dateRange(
                                                    sprint.starts_on,
                                                    sprint.ends_on,
                                                )}
                                            </span>
                                        </td>
                                        <td className="max-w-64 px-3 py-3.5 break-words">
                                            {sprint.goal ?? (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-3.5">
                                            <span className={pill}>
                                                {sprint.status_label}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3.5">
                                            {sprint.points_total}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                {sprint.status === 'planned' &&
                                                    canPlan && (
                                                        <>
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    act(
                                                                        'start',
                                                                        sprint.id,
                                                                    )
                                                                }
                                                            >
                                                                Démarrer
                                                            </Button>
                                                            <ConfirmButton
                                                                trigger={
                                                                    <Button
                                                                        size="sm"
                                                                        variant="ghost"
                                                                    >
                                                                        Supprimer
                                                                    </Button>
                                                                }
                                                                title={`Supprimer ${sprint.name} ?`}
                                                                description="Ses tickets retournent au backlog."
                                                                confirmLabel="Supprimer"
                                                                onConfirm={() =>
                                                                    router.delete(
                                                                        destroySprint.url(
                                                                            {
                                                                                ...args,
                                                                                sprint: sprint.id,
                                                                            },
                                                                        ),
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            />
                                                        </>
                                                    )}
                                                {sprint.status ===
                                                    'completed' && (
                                                    <Link
                                                        href={board(args, {
                                                            query: {
                                                                sprint: String(
                                                                    sprint.id,
                                                                ),
                                                            },
                                                        })}
                                                        className="text-primary underline underline-offset-4"
                                                    >
                                                        Voir le bilan
                                                    </Link>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    !active && (
                        <EmptyState
                            title="Aucun sprint pour l’instant"
                            description="Planifiez un premier sprint, puis placez-y des tickets depuis leur page."
                        />
                    )
                )}

                <p className="text-sm text-muted-foreground">
                    Backlog : {backlog_count} ticket
                    {backlog_count > 1 ? 's' : ''} hors sprint. Placez un ticket
                    dans un sprint depuis sa page.
                </p>

                {canPlan && (
                    <div className="grid grid-cols-1 items-start gap-5 md:grid-cols-[repeat(2,minmax(0,1fr))]">
                        <section
                            id="planifier"
                            aria-labelledby="plan-title"
                            className="scroll-mt-6 rounded-2xl border bg-card p-5"
                        >
                            <h2
                                id="plan-title"
                                className="font-serif text-2xl leading-tight"
                            >
                                Planifier un sprint
                            </h2>
                            <Form
                                {...storeSprint.form(args)}
                                resetOnSuccess
                                options={{ preserveScroll: true }}
                                className="mt-4 grid grid-cols-1 gap-4"
                            >
                                {({ processing, errors: formErrors }) => (
                                    <>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="sprint-name">
                                                Nom
                                            </Label>
                                            <Input
                                                id="sprint-name"
                                                name="name"
                                                required
                                                maxLength={60}
                                                placeholder="Sprint 26"
                                            />
                                            <InputError
                                                message={formErrors.name}
                                            />
                                        </div>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="sprint-goal">
                                                Objectif (facultatif)
                                            </Label>
                                            <Input
                                                id="sprint-goal"
                                                name="goal"
                                                maxLength={300}
                                                placeholder="Ce que le sprint doit livrer"
                                            />
                                            <InputError
                                                message={formErrors.goal}
                                            />
                                        </div>
                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-[repeat(2,minmax(0,1fr))]">
                                            <div className="grid min-w-0 grid-cols-1 gap-2">
                                                <Label htmlFor="sprint-start">
                                                    Début
                                                </Label>
                                                <Input
                                                    id="sprint-start"
                                                    name="starts_on"
                                                    type="date"
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        formErrors.starts_on
                                                    }
                                                />
                                            </div>
                                            <div className="grid min-w-0 grid-cols-1 gap-2">
                                                <Label htmlFor="sprint-end">
                                                    Fin
                                                </Label>
                                                <Input
                                                    id="sprint-end"
                                                    name="ends_on"
                                                    type="date"
                                                    required
                                                />
                                                <InputError
                                                    message={formErrors.ends_on}
                                                />
                                            </div>
                                        </div>
                                        <Button
                                            type="submit"
                                            size="lg"
                                            disabled={processing}
                                        >
                                            Enregistrer
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>

                        {active && (
                            <section
                                aria-labelledby="close-title"
                                className="rounded-2xl border bg-card p-5"
                            >
                                <h2
                                    id="close-title"
                                    className="font-serif text-2xl leading-tight break-words"
                                >
                                    Clôturer {active.name}
                                </h2>
                                <p className="mt-3 text-sm text-muted-foreground">
                                    {unfinished === 0
                                        ? 'Tous les tickets sont terminés.'
                                        : `${unfinished} ticket${unfinished > 1 ? 's ne sont pas terminés' : ' n’est pas terminé'} : ${unfinished > 1 ? 'ils retournent' : 'il retourne'} au backlog.`}
                                </p>
                                <div className="mt-4">
                                    <ConfirmButton
                                        trigger={
                                            <Button size="lg">
                                                Clôturer le sprint
                                            </Button>
                                        }
                                        title={`Clôturer ${active.name} ?`}
                                        description="Les tickets non terminés retournent au backlog. Un sprint clôturé ne se modifie plus."
                                        confirmLabel="Clôturer"
                                        onConfirm={() =>
                                            act('complete', active.id)
                                        }
                                    />
                                </div>
                            </section>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}
