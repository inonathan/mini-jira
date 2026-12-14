import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    usePage,
} from '@inertiajs/react';
import ConfirmButton from '@/components/confirm-button';
import InputError from '@/components/input-error';
import { NativeSelect, NativeTextarea } from '@/components/native-fields';
import TicketAttachments from '@/components/ticket-attachments';
import type { AttachmentData } from '@/components/ticket-attachments';
import TicketComments from '@/components/ticket-comments';
import type { CommentData } from '@/components/ticket-comments';
import MemberAvatar from '@/components/member-avatar';
import {
    LabelChip,
    PriorityBadge,
    StatusBadge,
} from '@/components/ticket-badges';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Check, Minus } from 'lucide-react';
import { index, show } from '@/routes/teams';
import { board, show as showProject } from '@/routes/teams/projects';
import {
    assignee as assigneeRoute,
    destroy,
    show as showTicket,
    sprint as sprintRoute,
    status as statusRoute,
    update,
} from '@/routes/teams/projects/tickets';
import type {
    LabelData,
    MemberOption,
    Option,
    ProjectRef,
    TeamRef,
} from '@/types/tickets';

type Props = {
    team: TeamRef;
    project: ProjectRef;
    ticket: {
        number: number;
        key: string;
        title: string;
        description: string | null;
        status: string;
        priority: string;
        points: number | null;
        assignee_id: number | null;
        sprint_id: number | null;
        reporter: string | null;
        label_ids: number[];
        created_at: string | null;
        updated_at: string | null;
    };
    comments: CommentData[];
    attachments: AttachmentData[];
    history: {
        id: number;
        author: string;
        author_id: number | null;
        text: string;
        at: string;
    }[];
    members: MemberOption[];
    labels: LabelData[];
    sprints: { id: number; name: string }[];
    statuses: Option[];
    priorities: Option[];
    points: number[];
    can: {
        update: boolean;
        assign: boolean;
        plan: boolean;
        interact: boolean;
        delete: boolean;
    };
};

export default function TicketShow({
    team,
    project,
    ticket,
    comments,
    attachments,
    history,
    members,
    labels,
    sprints,
    statuses,
    priorities,
    points,
    can,
}: Props) {
    const args = {
        team: team.slug,
        project: project.key,
        ticket: ticket.number,
    };
    const projectArgs = { team: team.slug, project: project.key };
    const nav = usePage().props.nav;
    const assignee = members.find((member) => member.id === ticket.assignee_id);
    const sprint = sprints.find((item) => item.id === ticket.sprint_id);
    const ticketLabels = labels.filter((label) =>
        ticket.label_ids.includes(label.id),
    );
    const statusLabel =
        statuses.find((status) => status.value === ticket.status)?.label ??
        ticket.status;
    const priorityLabel =
        priorities.find((priority) => priority.value === ticket.priority)
            ?.label ?? ticket.priority;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Mes équipes', href: index() },
            { title: team.name, href: show(team.slug) },
            { title: project.name, href: showProject(projectArgs) },
            { title: ticket.key, href: showTicket(args) },
        ],
    });

    const changeStatus = (value: string) => {
        router.patch(
            statusRoute.url(args),
            { status: value },
            { preserveScroll: true },
        );
    };

    const changeSprint = (value: string) => {
        router.patch(
            sprintRoute.url(args),
            { sprint_id: value === '' ? null : Number(value) },
            { preserveScroll: true },
        );
    };

    const changeAssignee = (value: string) => {
        router.patch(
            assigneeRoute.url(args),
            { assignee_id: value === '' ? null : Number(value) },
            { preserveScroll: true },
        );
    };

    const permissions: [string, boolean][] = [
        ['Modifier le ticket', can.update],
        ['Assigner', can.assign],
        ['Changer le statut', can.update],
        ['Supprimer', can.delete],
        ['Commenter', can.interact],
    ];

    const card = 'rounded-2xl border bg-card p-5';
    const cardTitle =
        'font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase';

    return (
        <>
            <Head title={`${ticket.key} ${ticket.title}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <div className="space-y-3">
                    <Link
                        href={board(projectArgs)}
                        className="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span aria-hidden="true">←</span>
                        Tableau du sprint
                    </Link>
                    <p className="font-mono text-xs tracking-[0.1em] text-muted-foreground uppercase">
                        {ticket.key} / {project.name}
                    </p>
                    <h1 className="font-serif text-4xl leading-tight break-words sm:text-5xl">
                        {ticket.title}
                    </h1>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            value={ticket.status}
                            label={statusLabel}
                        />
                        <PriorityBadge
                            value={ticket.priority}
                            label={priorityLabel}
                        />
                        {assignee && (
                            <span className="inline-flex items-center gap-2 rounded-full border bg-card py-0.5 pr-3 pl-0.5 text-xs font-medium">
                                <MemberAvatar
                                    userId={assignee.id}
                                    name={assignee.name}
                                    className="size-6 text-[10px]"
                                />
                                {assignee.name}
                            </span>
                        )}
                        {sprint && (
                            <span className="rounded-full border bg-card px-3 py-1 font-mono text-[11px] tracking-[0.1em] uppercase">
                                {sprint.name}
                            </span>
                        )}
                        {project.archived && (
                            <span className="rounded-full border px-3 py-1 text-xs">
                                Projet archivé : lecture seule
                            </span>
                        )}
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Créé le {ticket.created_at}
                        {ticket.reporter && ` par ${ticket.reporter}`} · modifié
                        le {ticket.updated_at}
                    </p>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="min-w-0 space-y-6">
                        <section
                            aria-labelledby="description-title"
                            className={card}
                        >
                            <h2 id="description-title" className={cardTitle}>
                                Description
                            </h2>
                            <div className="mt-3">
                                {can.update ? (
                                    <Form
                                        {...update.form(args)}
                                        options={{ preserveScroll: true }}
                                        className="space-y-5"
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <div className="grid min-w-0 grid-cols-1 gap-2">
                                                    <Label htmlFor="title">
                                                        Titre
                                                    </Label>
                                                    <Input
                                                        id="title"
                                                        name="title"
                                                        defaultValue={
                                                            ticket.title
                                                        }
                                                        required
                                                        maxLength={200}
                                                    />
                                                    <InputError
                                                        message={errors.title}
                                                    />
                                                </div>
                                                <div className="grid min-w-0 grid-cols-1 gap-2">
                                                    <Label htmlFor="description">
                                                        Description
                                                    </Label>
                                                    <NativeTextarea
                                                        id="description"
                                                        name="description"
                                                        defaultValue={
                                                            ticket.description ??
                                                            ''
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.description
                                                        }
                                                    />
                                                </div>
                                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-[repeat(2,minmax(0,1fr))]">
                                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                                        <Label htmlFor="priority">
                                                            Priorité
                                                        </Label>
                                                        <NativeSelect
                                                            id="priority"
                                                            name="priority"
                                                            defaultValue={
                                                                ticket.priority
                                                            }
                                                        >
                                                            {priorities.map(
                                                                (priority) => (
                                                                    <option
                                                                        key={
                                                                            priority.value
                                                                        }
                                                                        value={
                                                                            priority.value
                                                                        }
                                                                    >
                                                                        {
                                                                            priority.label
                                                                        }
                                                                    </option>
                                                                ),
                                                            )}
                                                        </NativeSelect>
                                                        <InputError
                                                            message={
                                                                errors.priority
                                                            }
                                                        />
                                                    </div>
                                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                                        <Label htmlFor="points">
                                                            Points
                                                        </Label>
                                                        <NativeSelect
                                                            id="points"
                                                            name="points"
                                                            defaultValue={
                                                                ticket.points ??
                                                                ''
                                                            }
                                                        >
                                                            <option value="">
                                                                Non estimé
                                                            </option>
                                                            {points.map(
                                                                (value) => (
                                                                    <option
                                                                        key={
                                                                            value
                                                                        }
                                                                        value={
                                                                            value
                                                                        }
                                                                    >
                                                                        {value}
                                                                    </option>
                                                                ),
                                                            )}
                                                        </NativeSelect>
                                                        <InputError
                                                            message={
                                                                errors.points
                                                            }
                                                        />
                                                    </div>
                                                </div>

                                                {labels.length > 0 && (
                                                    <fieldset className="grid grid-cols-1 gap-2">
                                                        <legend className="text-sm font-medium">
                                                            Étiquettes
                                                        </legend>
                                                        <div className="flex flex-wrap gap-4">
                                                            {labels.map(
                                                                (label) => (
                                                                    <label
                                                                        key={
                                                                            label.id
                                                                        }
                                                                        className="flex items-center gap-2 text-sm"
                                                                    >
                                                                        <input
                                                                            type="checkbox"
                                                                            name="label_ids[]"
                                                                            value={
                                                                                label.id
                                                                            }
                                                                            defaultChecked={ticket.label_ids.includes(
                                                                                label.id,
                                                                            )}
                                                                        />
                                                                        <span
                                                                            aria-hidden="true"
                                                                            className="size-2.5 rounded-full"
                                                                            style={{
                                                                                backgroundColor:
                                                                                    label.color,
                                                                            }}
                                                                        />
                                                                        {
                                                                            label.name
                                                                        }
                                                                    </label>
                                                                ),
                                                            )}
                                                        </div>
                                                    </fieldset>
                                                )}

                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    Enregistrer
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                ) : (
                                    <p className="break-words whitespace-pre-wrap">
                                        {ticket.description ??
                                            'Aucune description.'}
                                    </p>
                                )}
                            </div>
                        </section>

                        <TicketAttachments
                            args={args}
                            attachments={attachments}
                            canAttach={can.interact}
                        />

                        <TicketComments
                            args={args}
                            comments={comments}
                            members={members}
                            canComment={can.interact}
                        />
                    </div>

                    <aside className="min-w-0 space-y-4 self-start">
                        <section aria-labelledby="props-title" className={card}>
                            <h2 id="props-title" className={cardTitle}>
                                Propriétés
                            </h2>
                            <div className="mt-4 grid grid-cols-1 gap-4 text-sm">
                                <div className="grid min-w-0 grid-cols-1 gap-1.5">
                                    <Label htmlFor="status">Statut</Label>
                                    <NativeSelect
                                        id="status"
                                        value={ticket.status}
                                        disabled={!can.update}
                                        onChange={(event) =>
                                            changeStatus(event.target.value)
                                        }
                                    >
                                        {statuses.map((status) => (
                                            <option
                                                key={status.value}
                                                value={status.value}
                                            >
                                                {status.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <InputErrorFromPage name="status" />
                                </div>

                                <div className="grid min-w-0 grid-cols-1 gap-1.5">
                                    <Label htmlFor="assignee">Assigné à</Label>
                                    <NativeSelect
                                        id="assignee"
                                        value={ticket.assignee_id ?? ''}
                                        disabled={!can.assign}
                                        onChange={(event) =>
                                            changeAssignee(event.target.value)
                                        }
                                    >
                                        <option value="">Personne</option>
                                        {members.map((member) => (
                                            <option
                                                key={member.id}
                                                value={member.id}
                                            >
                                                {member.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <InputErrorFromPage name="assignee_id" />
                                </div>

                                <div className="grid min-w-0 grid-cols-1 gap-1.5">
                                    <Label htmlFor="sprint">Sprint</Label>
                                    <NativeSelect
                                        id="sprint"
                                        value={ticket.sprint_id ?? ''}
                                        disabled={!can.plan}
                                        onChange={(event) =>
                                            changeSprint(event.target.value)
                                        }
                                    >
                                        <option value="">
                                            Backlog (aucun)
                                        </option>
                                        {sprints.map((item) => (
                                            <option
                                                key={item.id}
                                                value={item.id}
                                            >
                                                {item.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <InputErrorFromPage name="sprint_id" />
                                </div>

                                <dl className="grid grid-cols-1 gap-3 border-t pt-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <dt className="text-muted-foreground">
                                            Estimation
                                        </dt>
                                        <dd>
                                            {ticket.points === null
                                                ? 'Non estimé'
                                                : `${ticket.points} points`}
                                        </dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3">
                                        <dt className="text-muted-foreground">
                                            Étiquettes
                                        </dt>
                                        <dd className="flex flex-wrap justify-end gap-1">
                                            {ticketLabels.length === 0
                                                ? 'Aucune'
                                                : ticketLabels.map((label) => (
                                                      <LabelChip
                                                          key={label.id}
                                                          label={label}
                                                      />
                                                  ))}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </section>

                        <section aria-labelledby="perm-title" className={card}>
                            <div className="flex items-center justify-between gap-2">
                                <h2 id="perm-title" className={cardTitle}>
                                    Permissions
                                </h2>
                                {nav?.current?.role && (
                                    <span className="text-xs font-medium text-primary">
                                        {nav.current.role.label}
                                    </span>
                                )}
                            </div>
                            <ul className="mt-4 grid grid-cols-1 gap-2.5 text-sm">
                                {permissions.map(([label, allowed]) => (
                                    <li
                                        key={label}
                                        className="flex items-center justify-between gap-3"
                                    >
                                        <span className="text-muted-foreground">
                                            {label}
                                        </span>
                                        <span
                                            className={
                                                allowed
                                                    ? 'inline-flex items-center gap-1 text-[#146c3a] dark:text-[#85d6a5]'
                                                    : 'inline-flex items-center gap-1 text-muted-foreground'
                                            }
                                        >
                                            {allowed ? (
                                                <Check
                                                    aria-hidden="true"
                                                    className="size-3.5"
                                                />
                                            ) : (
                                                <Minus
                                                    aria-hidden="true"
                                                    className="size-3.5"
                                                />
                                            )}
                                            {allowed ? 'Oui' : 'Non'}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </section>

                        <section
                            aria-labelledby="history-title"
                            className={card}
                        >
                            <h2 id="history-title" className={cardTitle}>
                                Historique
                            </h2>
                            <ul className="mt-4 grid grid-cols-1 gap-4">
                                {history.map((event) => (
                                    <li
                                        key={event.id}
                                        className="flex min-w-0 gap-3"
                                    >
                                        {event.author_id !== null ? (
                                            <MemberAvatar
                                                userId={event.author_id}
                                                name={event.author}
                                                className="size-7 text-[10px]"
                                            />
                                        ) : (
                                            <span
                                                aria-hidden="true"
                                                className="size-7 shrink-0 rounded-full bg-secondary"
                                            />
                                        )}
                                        <div className="min-w-0 text-sm">
                                            <p className="[overflow-wrap:anywhere]">
                                                <span className="font-medium">
                                                    {event.author}
                                                </span>{' '}
                                                {event.text}
                                            </p>
                                            <p className="mt-0.5 font-mono text-[10px] tracking-[0.08em] text-muted-foreground uppercase">
                                                {event.at}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                                {history.length === 0 && (
                                    <li className="text-sm text-muted-foreground">
                                        Aucun changement pour l’instant.
                                    </li>
                                )}
                            </ul>
                        </section>

                        {can.delete && (
                            <ConfirmButton
                                trigger={
                                    <Button
                                        variant="outline"
                                        className="w-full"
                                    >
                                        Supprimer le ticket
                                    </Button>
                                }
                                title={`Supprimer ${ticket.key} ?`}
                                description="Le ticket et son historique seront supprimés. Cette action est définitive."
                                confirmLabel="Supprimer"
                                onConfirm={() =>
                                    router.delete(destroy.url(args))
                                }
                            />
                        )}
                    </aside>
                </div>
            </div>
        </>
    );
}

function InputErrorFromPage({ name }: { name: string }) {
    const { errors } = usePage().props;

    return <InputError message={errors[name]} />;
}
