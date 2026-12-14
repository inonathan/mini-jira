import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/react';
import { Paperclip, MessageSquare, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import EmptyState from '@/components/empty-state';
import { NativeSelect } from '@/components/native-fields';
import MemberAvatar from '@/components/member-avatar';
import PageHeader from '@/components/page-header';
import {
    LabelChip,
    PriorityBadge,
    STATUS_DOT,
} from '@/components/ticket-badges';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dateRange, percent } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/teams';
import { board, show as showProject } from '@/routes/teams/projects';
import {
    create as createTicket,
    show as showTicket,
    status as statusRoute,
} from '@/routes/teams/projects/tickets';
import type {
    LabelData,
    MemberOption,
    ProjectRef,
    TeamRef,
} from '@/types/tickets';

type Card = {
    number: number;
    key: string;
    title: string;
    priority: string;
    priority_label: string;
    points: number | null;
    comments_count: number;
    attachments_count: number;
    assignee: { id: number; name: string } | null;
    labels: LabelData[];
};

type Column = { status: string; label: string; tickets: Card[] };

type Props = {
    team: TeamRef;
    project: ProjectRef;
    columns: Column[];
    truncated: boolean;
    filters: { sprint: string; assignee: string };
    sprint: {
        name: string;
        goal: string | null;
        starts_on: string;
        ends_on: string;
        status: string;
        days_left: number;
        total: number;
        done: number;
        points: number;
    } | null;
    sprints: { id: number; name: string; status_label: string }[];
    members: MemberOption[];
    can: { create: boolean; move: boolean };
};

export default function ProjectBoard({
    team,
    project,
    columns,
    truncated,
    filters,
    sprint,
    sprints,
    members,
    can,
}: Props) {
    const { errors } = usePage().props;
    const [dragging, setDragging] = useState<number | null>(null);
    const [over, setOver] = useState<string | null>(null);
    const [query, setQuery] = useState('');
    const [priority, setPriority] = useState('');
    const [tab, setTab] = useState(columns[0]?.status ?? 'todo');
    const projectArgs = { team: team.slug, project: project.key };

    setLayoutProps({
        breadcrumbs: [
            { title: 'Mes équipes', href: index() },
            { title: team.name, href: show(team.slug) },
            { title: project.name, href: showProject(projectArgs) },
            { title: 'Tableau', href: board(projectArgs) },
        ],
    });

    const priorities = useMemo(() => {
        const seen = new Map<string, string>();

        for (const column of columns) {
            for (const card of column.tickets) {
                seen.set(card.priority, card.priority_label);
            }
        }

        return [...seen.entries()];
    }, [columns]);

    const needle = query.trim().toLowerCase();
    const visible = (card: Card) =>
        (priority === '' || card.priority === priority) &&
        (needle === '' ||
            card.title.toLowerCase().includes(needle) ||
            card.key.toLowerCase().includes(needle));

    const total = columns.reduce(
        (sum, column) => sum + column.tickets.length,
        0,
    );
    const shown = columns.reduce(
        (sum, column) => sum + column.tickets.filter(visible).length,
        0,
    );

    const filter = (change: Partial<Props['filters']>) => {
        const next = { ...filters, ...change };
        const params = Object.fromEntries(
            Object.entries(next).filter(([, value]) => Boolean(value)),
        );

        router.get(board.url(projectArgs), params, {
            preserveState: true,
            replace: true,
        });
    };

    const move = (ticket: number, status: string) => {
        router.patch(
            statusRoute.url({ ...projectArgs, ticket }),
            { status },
            { preserveScroll: true },
        );
    };

    const drop = (status: string) => {
        if (dragging !== null) {
            move(dragging, status);
        }

        setDragging(null);
        setOver(null);
    };

    const progress = sprint ? percent(sprint.done, sprint.total) : 0;

    const hasServerFilter = Boolean(filters.assignee);
    const noTicket = total === 0 && !hasServerFilter;
    const noResult = !noTicket && shown === 0;

    const clearFilters = () => {
        setQuery('');
        setPriority('');

        if (hasServerFilter) {
            filter({ assignee: '' });
        }
    };

    return (
        <>
            <Head title={`Tableau de ${project.name}`} />

            <div className="mx-auto w-full max-w-[96rem] space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={
                        sprint
                            ? `${sprint.name} · ${dateRange(sprint.starts_on, sprint.ends_on)}`
                            : `Projet · ${project.key}`
                    }
                    title={sprint ? 'Tableau du sprint' : 'Tableau'}
                    description={
                        sprint ? (
                            <>
                                {sprint.done}{' '}
                                {sprint.done > 1
                                    ? 'tickets terminés'
                                    : 'ticket terminé'}{' '}
                                sur {sprint.total} · {sprint.points} points
                                engagés.
                                {sprint.goal
                                    ? ` Objectif : ${sprint.goal}`
                                    : ''}
                            </>
                        ) : project.archived ? (
                            'Projet archivé : lecture seule.'
                        ) : (
                            'Tous les tickets du projet, par statut.'
                        )
                    }
                    actions={
                        sprint && (
                            <div className="flex gap-3">
                                <div className="min-w-28 rounded-2xl bg-primary px-5 py-3 text-primary-foreground">
                                    <p className="font-mono text-[10px] tracking-[0.14em] uppercase">
                                        Échéance
                                    </p>
                                    <p className="mt-1 font-serif text-2xl leading-none">
                                        {sprint.days_left}{' '}
                                        {sprint.days_left > 1
                                            ? 'jours'
                                            : 'jour'}
                                    </p>
                                </div>
                                <div className="min-w-32 rounded-2xl border bg-card px-5 py-3">
                                    <p className="font-mono text-[10px] tracking-[0.14em] text-muted-foreground uppercase">
                                        Avancement
                                    </p>
                                    <p className="mt-1 font-serif text-2xl leading-none">
                                        {progress}%
                                    </p>
                                    <div
                                        role="progressbar"
                                        aria-label="Avancement du sprint"
                                        aria-valuemin={0}
                                        aria-valuemax={100}
                                        aria-valuenow={progress}
                                        className="mt-2 h-1 overflow-hidden rounded-full bg-secondary"
                                    >
                                        <div
                                            className="h-full rounded-full bg-primary"
                                            style={{ width: `${progress}%` }}
                                        />
                                    </div>
                                </div>
                            </div>
                        )
                    }
                />

                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-72">
                        <Search
                            aria-hidden="true"
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            type="search"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Rechercher un ticket…"
                            aria-label="Rechercher un ticket"
                            className="pl-9"
                        />
                    </div>
                    <NativeSelect
                        aria-label="Priorité"
                        value={priority}
                        onChange={(event) => setPriority(event.target.value)}
                    >
                        <option value="">Toutes priorités</option>
                        {priorities.map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Assigné"
                        value={filters.assignee}
                        onChange={(event) =>
                            filter({ assignee: event.target.value })
                        }
                    >
                        <option value="">Toute l’équipe</option>
                        <option value="me">Moi</option>
                        <option value="none">Non assignés</option>
                        {members.map((member) => (
                            <option key={member.id} value={String(member.id)}>
                                {member.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Sprint"
                        value={filters.sprint}
                        onChange={(event) =>
                            filter({ sprint: event.target.value })
                        }
                    >
                        <option value="all">Tous les tickets</option>
                        <option value="none">Backlog (hors sprint)</option>
                        {sprints.map((item) => (
                            <option key={item.id} value={String(item.id)}>
                                {item.name} ({item.status_label})
                            </option>
                        ))}
                    </NativeSelect>
                    <span className="font-mono text-xs text-muted-foreground">
                        {shown} / {total}
                    </span>
                </div>

                {errors.status && (
                    <p
                        role="alert"
                        className="rounded-xl border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
                    >
                        {errors.status}
                    </p>
                )}

                {truncated && (
                    <p className="text-sm text-muted-foreground">
                        Seuls les 300 premiers tickets sont affichés : filtrez
                        par sprint ou par personne pour voir les autres.
                    </p>
                )}

                {noTicket ? (
                    <EmptyState
                        title={
                            sprint
                                ? 'Aucun ticket dans ce sprint'
                                : 'Aucun ticket'
                        }
                        description={
                            sprint
                                ? 'Ajoutez un ticket ou reprenez-en depuis le backlog.'
                                : 'Ce projet n’a pas encore de ticket.'
                        }
                        action={
                            can.create && (
                                <Button asChild>
                                    <Link href={createTicket(projectArgs)}>
                                        Nouveau ticket
                                    </Link>
                                </Button>
                            )
                        }
                    />
                ) : noResult ? (
                    <EmptyState
                        title="Aucun résultat"
                        description="Aucun ticket ne correspond à ces filtres."
                        action={
                            <Button type="button" onClick={clearFilters}>
                                Effacer les filtres
                            </Button>
                        }
                    />
                ) : (
                    <>
                        <div
                            role="tablist"
                            aria-label="Colonnes du tableau"
                            className="flex gap-2 overflow-x-auto md:hidden"
                        >
                            {columns.map((column) => (
                                <button
                                    key={column.status}
                                    type="button"
                                    role="tab"
                                    aria-selected={tab === column.status}
                                    onClick={() => setTab(column.status)}
                                    className={cn(
                                        'shrink-0 rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                        tab === column.status
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-card text-foreground',
                                    )}
                                >
                                    {column.label} ·{' '}
                                    {column.tickets.filter(visible).length}
                                </button>
                            ))}
                        </div>

                        <div className="grid grid-cols-1 gap-4 md:grid-cols-[repeat(2,minmax(0,1fr))] xl:grid-cols-[repeat(4,minmax(0,1fr))]">
                            {columns.map((column) => {
                                const cards = column.tickets.filter(visible);

                                return (
                                    <section
                                        key={column.status}
                                        aria-label={column.label}
                                        onDragOver={(event) => {
                                            if (can.move) {
                                                event.preventDefault();
                                                setOver(column.status);
                                            }
                                        }}
                                        onDragLeave={() => setOver(null)}
                                        onDrop={(event) => {
                                            event.preventDefault();
                                            drop(column.status);
                                        }}
                                        className={cn(
                                            'min-h-48 flex-col gap-3 rounded-2xl bg-column p-3 md:flex',
                                            tab === column.status
                                                ? 'flex'
                                                : 'hidden',
                                            over === column.status &&
                                                'ring-2 ring-ring',
                                        )}
                                    >
                                        <h2 className="flex items-center gap-2 px-1 font-mono text-xs tracking-[0.12em] uppercase">
                                            <span
                                                aria-hidden="true"
                                                className={cn(
                                                    'size-2 rounded-full',
                                                    STATUS_DOT[column.status],
                                                )}
                                            />
                                            {column.label}
                                            <span className="ml-auto text-muted-foreground">
                                                {cards.length}
                                            </span>
                                        </h2>

                                        {cards.map((card) => (
                                            <article
                                                key={card.number}
                                                draggable={can.move}
                                                onDragStart={() =>
                                                    setDragging(card.number)
                                                }
                                                onDragEnd={() => {
                                                    setDragging(null);
                                                    setOver(null);
                                                }}
                                                className={cn(
                                                    'space-y-3 rounded-2xl border bg-card p-4 shadow-xs',
                                                    can.move &&
                                                        'md:cursor-grab',
                                                    dragging === card.number &&
                                                        'opacity-50',
                                                )}
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="font-mono text-[11px] tracking-[0.1em] text-muted-foreground">
                                                        {card.key}
                                                    </span>
                                                    <PriorityBadge
                                                        value={card.priority}
                                                        label={
                                                            card.priority_label
                                                        }
                                                    />
                                                </div>
                                                <Link
                                                    href={showTicket({
                                                        ...projectArgs,
                                                        ticket: card.number,
                                                    })}
                                                    className="block text-[15px] leading-snug font-medium break-words hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                                >
                                                    {card.title}
                                                </Link>
                                                {card.labels.length > 0 && (
                                                    <div className="flex flex-wrap gap-1">
                                                        {card.labels.map(
                                                            (label) => (
                                                                <LabelChip
                                                                    key={
                                                                        label.id
                                                                    }
                                                                    label={
                                                                        label
                                                                    }
                                                                />
                                                            ),
                                                        )}
                                                    </div>
                                                )}
                                                <div className="flex items-center gap-2 border-t pt-3 text-xs text-muted-foreground">
                                                    {card.assignee ? (
                                                        <MemberAvatar
                                                            userId={
                                                                card.assignee.id
                                                            }
                                                            name={
                                                                card.assignee
                                                                    .name
                                                            }
                                                            className="size-7 text-[10px]"
                                                        />
                                                    ) : (
                                                        <span className="text-xs">
                                                            Non assigné
                                                        </span>
                                                    )}
                                                    {card.assignee && (
                                                        <span className="sr-only">
                                                            {card.assignee.name}
                                                        </span>
                                                    )}
                                                    {card.points !== null && (
                                                        <span className="font-mono">
                                                            {card.points} pt
                                                        </span>
                                                    )}
                                                    <span className="ml-auto inline-flex items-center gap-3">
                                                        {card.comments_count >
                                                            0 && (
                                                            <span
                                                                className="inline-flex items-center gap-1"
                                                                title="Commentaires"
                                                            >
                                                                <MessageSquare
                                                                    aria-hidden="true"
                                                                    className="size-3.5"
                                                                />
                                                                {
                                                                    card.comments_count
                                                                }
                                                                <span className="sr-only">
                                                                    commentaires
                                                                </span>
                                                            </span>
                                                        )}
                                                        {card.attachments_count >
                                                            0 && (
                                                            <span
                                                                className="inline-flex items-center gap-1"
                                                                title="Pièces jointes"
                                                            >
                                                                <Paperclip
                                                                    aria-hidden="true"
                                                                    className="size-3.5"
                                                                />
                                                                {
                                                                    card.attachments_count
                                                                }
                                                                <span className="sr-only">
                                                                    pièces
                                                                    jointes
                                                                </span>
                                                            </span>
                                                        )}
                                                    </span>
                                                </div>
                                                {can.move && (
                                                    <NativeSelect
                                                        aria-label={`Déplacer ${card.key}`}
                                                        className="h-9 w-full text-xs md:sr-only md:focus:not-sr-only"
                                                        value={column.status}
                                                        onChange={(event) =>
                                                            move(
                                                                card.number,
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    >
                                                        {columns.map(
                                                            (target) => (
                                                                <option
                                                                    key={
                                                                        target.status
                                                                    }
                                                                    value={
                                                                        target.status
                                                                    }
                                                                >
                                                                    {
                                                                        target.label
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                )}
                                            </article>
                                        ))}

                                        {cards.length === 0 && (
                                            <p className="px-1 text-sm text-muted-foreground">
                                                Aucun ticket.
                                            </p>
                                        )}
                                    </section>
                                );
                            })}
                        </div>
                    </>
                )}

                {can.move && (
                    <p className="text-center text-xs text-muted-foreground md:hidden">
                        Le statut se change dans la liste, sans glisser-déposer.
                    </p>
                )}
            </div>
        </>
    );
}
