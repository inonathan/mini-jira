import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { NativeSelect, NativeTextarea } from '@/components/native-fields';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show } from '@/routes/teams';
import { show as showProject } from '@/routes/teams/projects';
import { store } from '@/routes/teams/projects/tickets';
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
    members: MemberOption[];
    labels: LabelData[];
    priorities: Option[];
    points: number[];
};

export default function TicketCreate({
    team,
    project,
    members,
    labels,
    priorities,
    points,
}: Props) {
    const projectArgs = { team: team.slug, project: project.key };

    setLayoutProps({
        breadcrumbs: [
            { title: 'Mes équipes', href: index() },
            { title: team.name, href: show(team.slug) },
            { title: project.name, href: showProject(projectArgs) },
            { title: 'Nouveau ticket', href: store.url(projectArgs) },
        ],
    });

    return (
        <>
            <Head title="Nouveau ticket" />

            <div className="mx-auto w-full max-w-2xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={`Projet · ${project.key}`}
                    title="Nouveau ticket"
                />

                <Form
                    {...store.form(projectArgs)}
                    className="overflow-hidden rounded-3xl border bg-card shadow-sm"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="space-y-5 p-6">
                                <div className="grid min-w-0 grid-cols-1 gap-2">
                                    <Label htmlFor="title">Titre</Label>
                                    <Input
                                        id="title"
                                        name="title"
                                        required
                                        maxLength={200}
                                        autoFocus
                                    />
                                    <InputError message={errors.title} />
                                </div>

                                <div className="grid min-w-0 grid-cols-1 gap-2">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <NativeTextarea
                                        id="description"
                                        name="description"
                                    />
                                    <InputError message={errors.description} />
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-[repeat(3,minmax(0,1fr))]">
                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                        <Label htmlFor="priority">
                                            Priorité
                                        </Label>
                                        <NativeSelect
                                            id="priority"
                                            name="priority"
                                            defaultValue="medium"
                                        >
                                            {priorities.map((priority) => (
                                                <option
                                                    key={priority.value}
                                                    value={priority.value}
                                                >
                                                    {priority.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError message={errors.priority} />
                                    </div>
                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                        <Label htmlFor="points">Points</Label>
                                        <NativeSelect id="points" name="points">
                                            <option value="">Non estimé</option>
                                            {points.map((value) => (
                                                <option
                                                    key={value}
                                                    value={value}
                                                >
                                                    {value}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError message={errors.points} />
                                    </div>
                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                        <Label htmlFor="assignee_id">
                                            Assigné
                                        </Label>
                                        <NativeSelect
                                            id="assignee_id"
                                            name="assignee_id"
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
                                        <InputError
                                            message={errors.assignee_id}
                                        />
                                    </div>
                                </div>

                                {labels.length > 0 && (
                                    <fieldset className="grid grid-cols-1 gap-2">
                                        <legend className="text-sm font-medium">
                                            Étiquettes
                                        </legend>
                                        <div className="flex flex-wrap gap-4">
                                            {labels.map((label) => (
                                                <label
                                                    key={label.id}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name="label_ids[]"
                                                        value={label.id}
                                                    />
                                                    <span
                                                        aria-hidden="true"
                                                        className="size-2.5 rounded-full"
                                                        style={{
                                                            backgroundColor:
                                                                label.color,
                                                        }}
                                                    />
                                                    {label.name}
                                                </label>
                                            ))}
                                        </div>
                                    </fieldset>
                                )}
                            </div>

                            <div className="flex items-center justify-end gap-2 border-t bg-secondary/60 px-6 py-4">
                                <Button asChild variant="ghost">
                                    <Link href={showProject(projectArgs)}>
                                        Annuler
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    Créer le ticket
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
