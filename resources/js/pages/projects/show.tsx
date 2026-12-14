import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { MessageSquare, Paperclip, Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import EmptyState from '@/components/empty-state';
import { NativeSelect } from '@/components/native-fields';
import MemberAvatar from '@/components/member-avatar';
import PageHeader from '@/components/page-header';
import {
    LabelChip,
    PriorityBadge,
    StatusBadge,
} from '@/components/ticket-badges';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/teams';
import { show as showProject, settings } from '@/routes/teams/projects';
import {
    create as createTicket,
    show as showTicket,
} from '@/routes/teams/projects/tickets';
import type {
    LabelData,
    MemberOption,
    Option,
    ProjectRef,
    TeamRef,
    TicketRow,
} from '@/types/tickets';

type Filters = {
    status?: string;
    priority?: string;
    assignee?: string;
    label?: string;
    sprint?: string;
    q?: string;
};

type Props = {
    team: TeamRef;
    project: ProjectRef;
    tickets: {
        data: TicketRow[];
        total: number;
        from: number | null;
        to: number | null;
        prev_url: string | null;
        next_url: string | null;
    };
    filters: Filters;
    members: MemberOption[];
    labels: LabelData[];
    sprints: { id: number; name: string }[];
    statuses: Option[];
    priorities: Option[];
    can: { create: boolean; settings: boolean };
};

export default function ProjectShow({
    team,
    project,
    tickets,
    filters,
    members,
    labels,
    sprints,
    statuses,
    priorities,
    can,
}: Props) {
    const [q, setQ] = useState(filters.q ?? '');
    const hasFilters = Object.values(filters).some(Boolean);
    const projectArgs = { team: team.slug, project: project.key };

    setLayoutProps({
        breadcrumbs: [
            { title: 'Mes équipes', href: index() },
            { title: team.name, href: show(team.slug) },
            { title: project.name, href: showProject(projectArgs) },
        ],
    });

    const apply = (change: Filters) => {
        const next: Filters = { ...filters, q, ...change };
        const params = Object.fromEntries(
            Object.entries(next).filter(([, value]) => Boolean(value)),
        );

        router.get(showProject.url(projectArgs), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const search = (event: FormEvent) => {
        event.preventDefault();
        apply({ q });
    };

    const reset = () => {
        setQ('');
        router.get(showProject.url(projectArgs), {}, { replace: true });
    };

    return (
        <>
            <Head title={project.name} />

            <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={`Projet · ${project.key}`}
                    title="Tous les tickets"
                    description={
                        project.archived
                            ? 'Projet archivé : lecture seule.'
                            : 'Vue compacte pour les revues de sprint, du plus récent au plus ancien.'
                    }
                    actions={
                        can.settings && (
                            <Button asChild variant="outline">
                                <Link href={settings(projectArgs)}>
                                    Réglages
                                </Link>
                            </Button>
                        )
                    }
                />

                <form
                    onSubmit={search}
                    className="flex flex-wrap items-center gap-2"
                    aria-label="Filtres"
                >
                    <div className="relative w-full sm:w-72">
                        <Search
                            aria-hidden="true"
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            type="search"
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            placeholder="Rechercher un ticket…"
                            aria-label="Rechercher dans les titres"
                            className="pl-9"
                        />
                    </div>
                    <Button
                        type="submit"
                        variant="secondary"
                        className="sr-only focus:not-sr-only"
                    >
                        Rechercher
                    </Button>
                    <NativeSelect
                        aria-label="Statut"
                        value={filters.status ?? ''}
                        onChange={(event) =>
                            apply({ status: event.target.value })
                        }
                    >
                        <option value="">Tous les statuts</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Priorité"
                        value={filters.priority ?? ''}
                        onChange={(event) =>
                            apply({ priority: event.target.value })
                        }
                    >
                        <option value="">Toutes les priorités</option>
                        {priorities.map((priority) => (
                            <option key={priority.value} value={priority.value}>
                                {priority.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Assigné"
                        value={filters.assignee ?? ''}
                        onChange={(event) =>
                            apply({ assignee: event.target.value })
                        }
                    >
                        <option value="">Tout le monde</option>
                        <option value="me">Moi</option>
                        <option value="none">Non assignés</option>
                        {members.map((member) => (
                            <option key={member.id} value={String(member.id)}>
                                {member.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Étiquette"
                        value={filters.label ?? ''}
                        onChange={(event) =>
                            apply({ label: event.target.value })
                        }
                    >
                        <option value="">Toutes les étiquettes</option>
                        {labels.map((label) => (
                            <option key={label.id} value={String(label.id)}>
                                {label.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Sprint"
                        value={filters.sprint ?? ''}
                        onChange={(event) =>
                            apply({ sprint: event.target.value })
                        }
                    >
                        <option value="">Tous les sprints</option>
                        <option value="none">Backlog (hors sprint)</option>
                        {sprints.map((sprint) => (
                            <option key={sprint.id} value={String(sprint.id)}>
                                {sprint.name}
                            </option>
                        ))}
                    </NativeSelect>
                    {hasFilters && (
                        <Button type="button" variant="ghost" onClick={reset}>
                            Effacer les filtres
                        </Button>
                    )}
                </form>

                {tickets.data.length === 0 ? (
                    hasFilters ? (
                        <EmptyState
                            title="Aucun résultat"
                            description="Aucun ticket ne correspond à ces filtres."
                            action={
                                <Button type="button" onClick={reset}>
                                    Effacer les filtres
                                </Button>
                            }
                        />
                    ) : (
                        <EmptyState
                            title="Aucun ticket"
                            description="Ce projet n’a pas encore de ticket."
                            action={
                                can.create && (
                                    <Button asChild>
                                        <Link href={createTicket(projectArgs)}>
                                            Créer le premier ticket
                                        </Link>
                                    </Button>
                                )
                            }
                        />
                    )
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">
                                Tickets du projet {project.name}
                            </caption>
                            <thead className="border-b font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-5 py-3.5 font-normal">
                                        Ticket
                                    </th>
                                    <th className="px-3 py-3.5 font-normal">
                                        Statut
                                    </th>
                                    <th className="px-3 py-3.5 font-normal">
                                        Priorité
                                    </th>
                                    <th className="px-5 py-3.5 font-normal">
                                        Assignation
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {tickets.data.map((ticket) => (
                                    <tr key={ticket.number}>
                                        <td className="px-5 py-4">
                                            <span className="font-mono text-[11px] tracking-[0.1em] text-muted-foreground">
                                                {ticket.key}
                                                {ticket.sprint &&
                                                    ` · ${ticket.sprint}`}
                                                {ticket.points !== null &&
                                                    ` · ${ticket.points} pt`}
                                            </span>
                                            <Link
                                                href={showTicket({
                                                    ...projectArgs,
                                                    ticket: ticket.number,
                                                })}
                                                className="mt-0.5 block font-medium break-words hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                            >
                                                {ticket.title}
                                            </Link>
                                            {ticket.labels.length > 0 && (
                                                <span className="mt-1.5 flex flex-wrap gap-1">
                                                    {ticket.labels.map(
                                                        (label) => (
                                                            <LabelChip
                                                                key={label.id}
                                                                label={label}
                                                            />
                                                        ),
                                                    )}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-4">
                                            <StatusBadge
                                                value={ticket.status}
                                                label={ticket.status_label}
                                            />
                                        </td>
                                        <td className="px-3 py-4">
                                            <PriorityBadge
                                                value={ticket.priority}
                                                label={ticket.priority_label}
                                            />
                                        </td>
                                        <td className="px-5 py-4 whitespace-nowrap">
                                            <span className="inline-flex items-center gap-2 text-muted-foreground">
                                                {ticket.assignee ? (
                                                    <>
                                                        <MemberAvatar
                                                            userId={
                                                                ticket.assignee
                                                                    .id
                                                            }
                                                            name={
                                                                ticket.assignee
                                                                    .name
                                                            }
                                                            className="size-7 text-[10px]"
                                                        />
                                                        <span className="sr-only">
                                                            {
                                                                ticket.assignee
                                                                    .name
                                                            }
                                                        </span>
                                                    </>
                                                ) : (
                                                    <span>Non assigné</span>
                                                )}
                                                {ticket.comments_count > 0 && (
                                                    <span className="inline-flex items-center gap-1 text-xs">
                                                        <MessageSquare
                                                            aria-hidden="true"
                                                            className="size-3.5"
                                                        />
                                                        {ticket.comments_count}
                                                        <span className="sr-only">
                                                            commentaires
                                                        </span>
                                                    </span>
                                                )}
                                                {ticket.attachments_count >
                                                    0 && (
                                                    <span className="inline-flex items-center gap-1 text-xs">
                                                        <Paperclip
                                                            aria-hidden="true"
                                                            className="size-3.5"
                                                        />
                                                        {
                                                            ticket.attachments_count
                                                        }
                                                        <span className="sr-only">
                                                            pièces jointes
                                                        </span>
                                                    </span>
                                                )}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {tickets.total > 0 && (
                    <nav
                        aria-label="Pagination"
                        className="flex items-center justify-between text-sm text-muted-foreground"
                    >
                        <span>
                            {tickets.from}–{tickets.to} sur {tickets.total}
                        </span>
                        <span className="flex gap-2">
                            {tickets.prev_url ? (
                                <Button asChild variant="outline" size="sm">
                                    <Link
                                        href={tickets.prev_url}
                                        preserveScroll
                                    >
                                        Précédent
                                    </Link>
                                </Button>
                            ) : null}
                            {tickets.next_url ? (
                                <Button asChild variant="outline" size="sm">
                                    <Link
                                        href={tickets.next_url}
                                        preserveScroll
                                    >
                                        Suivant
                                    </Link>
                                </Button>
                            ) : null}
                        </span>
                    </nav>
                )}
            </div>
        </>
    );
}
