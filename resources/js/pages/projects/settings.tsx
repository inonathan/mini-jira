import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import ColorPicker from '@/components/color-picker';
import ConfirmButton from '@/components/confirm-button';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { LabelChip } from '@/components/ticket-badges';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/teams/projects';
import {
    destroy as destroyLabel,
    store as storeLabel,
    update as updateLabel,
} from '@/routes/teams/projects/labels';
import type { LabelData, ProjectRef, TeamRef } from '@/types/tickets';

type LabelRow = LabelData & { tickets_count: number };

type Props = {
    team: TeamRef;
    project: ProjectRef;
    labels: LabelRow[];
    can: { manage: boolean };
};

function EditLabel({
    label,
    args,
}: {
    label: LabelRow;
    args: { team: string; project: string };
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    variant="link"
                    size="sm"
                    className="h-auto p-0"
                    aria-label={`Modifier ${label.name}`}
                >
                    Modifier
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Modifier l’étiquette</DialogTitle>
                <DialogDescription>
                    Le nom et la couleur changent sur tous les tickets qui
                    l’utilisent.
                </DialogDescription>
                <Form
                    {...updateLabel.form({ ...args, label: label.id })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid grid-cols-1 gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid grid-cols-1 gap-2">
                                <Label htmlFor={`label-name-${label.id}`}>
                                    Nom
                                </Label>
                                <Input
                                    id={`label-name-${label.id}`}
                                    name="name"
                                    defaultValue={label.name}
                                    required
                                    maxLength={40}
                                    minLength={2}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <ColorPicker
                                legend="Couleur"
                                defaultValue={label.color}
                                idPrefix={`edit-${label.id}`}
                            />
                            <InputError message={errors.color} />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Annuler
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Enregistrer
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function ProjectLabels({ team, project, labels, can }: Props) {
    const args = { team: team.slug, project: project.key };

    return (
        <>
            <Head title={`Étiquettes de ${project.name}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={`Projet · ${project.key}`}
                    title="Étiquettes"
                    description="Les étiquettes sont propres à chaque projet."
                />

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    {labels.length === 0 ? (
                        <EmptyState
                            title="Aucune étiquette"
                            description="Ajoutez-en une avec le formulaire : elle pourra ensuite être choisie sur chaque ticket."
                        />
                    ) : (
                        <div className="overflow-x-auto rounded-2xl border bg-card">
                            <table className="w-full min-w-[20rem] text-left text-sm">
                                <caption className="sr-only">
                                    Étiquettes du projet {project.name}
                                </caption>
                                <thead className="border-b font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-5 py-3.5 font-normal">
                                            Étiquette
                                        </th>
                                        <th className="px-3 py-3.5 font-normal">
                                            Tickets
                                        </th>
                                        <th className="px-5 py-3.5 font-normal">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {labels.map((label) => (
                                        <tr key={label.id}>
                                            <td className="px-5 py-3.5">
                                                <LabelChip label={label} />
                                            </td>
                                            <td className="px-3 py-3.5">
                                                {label.tickets_count}
                                            </td>
                                            <td className="px-3 py-3.5 sm:px-5">
                                                <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                                                    <EditLabel
                                                        label={label}
                                                        args={args}
                                                    />
                                                    <ConfirmButton
                                                        trigger={
                                                            <Button
                                                                variant="link"
                                                                size="sm"
                                                                className="h-auto p-0 text-destructive"
                                                                aria-label={`Supprimer ${label.name}`}
                                                            >
                                                                Supprimer
                                                            </Button>
                                                        }
                                                        title={`Supprimer « ${label.name} » ?`}
                                                        description="L’étiquette sera retirée de tous les tickets."
                                                        confirmLabel="Supprimer"
                                                        onConfirm={() =>
                                                            router.delete(
                                                                destroyLabel.url(
                                                                    {
                                                                        ...args,
                                                                        label: label.id,
                                                                    },
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    />
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-5">
                        <section
                            aria-labelledby="new-label"
                            className="rounded-2xl border bg-card p-5"
                        >
                            <h2
                                id="new-label"
                                className="font-serif text-2xl leading-tight"
                            >
                                Nouvelle étiquette
                            </h2>
                            <Form
                                {...storeLabel.form(args)}
                                resetOnSuccess
                                options={{ preserveScroll: true }}
                                className="mt-4 grid grid-cols-1 gap-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="label-name">
                                                Nom
                                            </Label>
                                            <Input
                                                id="label-name"
                                                name="name"
                                                required
                                                maxLength={40}
                                                minLength={2}
                                                placeholder="Ex. Sécurité"
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <ColorPicker
                                            legend="Couleur"
                                            idPrefix="new"
                                        />
                                        <InputError message={errors.color} />
                                        <Button
                                            type="submit"
                                            size="lg"
                                            disabled={processing}
                                        >
                                            Ajouter
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>

                        {can.manage && (
                            <section
                                aria-labelledby="rename-project"
                                className="rounded-2xl border bg-card p-5"
                            >
                                <h2
                                    id="rename-project"
                                    className="font-serif text-2xl leading-tight"
                                >
                                    Nom du projet
                                </h2>
                                <Form
                                    key={project.name}
                                    {...update.form(args)}
                                    options={{ preserveScroll: true }}
                                    className="mt-4 grid grid-cols-1 gap-3"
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
                                                    defaultValue={project.name}
                                                    required
                                                    maxLength={60}
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                La clé {project.key} ne change
                                                pas : elle fait partie du numéro
                                                de chaque ticket.
                                            </p>
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                Renommer
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            </section>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
