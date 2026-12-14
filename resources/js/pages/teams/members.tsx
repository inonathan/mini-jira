import { Form, Head, router, usePage } from '@inertiajs/react';
import ConfirmButton from '@/components/confirm-button';
import InputError from '@/components/input-error';
import MemberAvatar from '@/components/member-avatar';
import { NativeSelect } from '@/components/native-fields';
import PageHeader from '@/components/page-header';
import TeamNav from '@/components/team-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { destroy, update } from '@/routes/teams';
import {
    destroy as cancelInvitation,
    store as invite,
} from '@/routes/teams/invitations';
import {
    destroy as removeMember,
    update as updateMember,
} from '@/routes/teams/members';

type Member = {
    id: number;
    user_id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    last_admin: boolean;
};

type PendingInvitation = {
    id: number;
    email: string;
    role: string;
    role_label: string;
    expires_at: string;
    expires_in: string;
    expired: boolean;
};

type Props = {
    team: { name: string; slug: string };
    projects: { key: string }[];
    members: Member[];
    invitations: PendingInvitation[];
    roles: { value: string; label: string }[];
    can: { manage: boolean };
};

const head =
    'border-b font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase';

export default function TeamMembers({
    team,
    projects,
    members,
    invitations,
    roles,
    can,
}: Props) {
    const { auth, errors } = usePage().props;

    const changeRole = (member: Member, role: string) => {
        router.patch(
            updateMember.url({ team: team.slug, membership: member.id }),
            { role },
            { preserveScroll: true },
        );
    };

    const remove = (member: Member) => {
        router.delete(
            removeMember.url({ team: team.slug, membership: member.id }),
            { preserveScroll: true },
        );
    };

    const resend = (invitation: PendingInvitation) => {
        router.post(
            invite.url(team.slug),
            { email: invitation.email, role: invitation.role },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={`Membres de ${team.name}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={team.name}
                    title="Membres et invitations"
                    description={`Le rôle vaut pour cette équipe. Une équipe garde toujours au moins un administrateur. ${projects.length} projet${projects.length > 1 ? 's' : ''}, ${members.length} membre${members.length > 1 ? 's' : ''}.`}
                />

                <TeamNav team={team.slug} current="members" />

                {can.manage && (
                    <section
                        aria-labelledby="invite-title"
                        className="rounded-2xl border bg-card p-5"
                    >
                        <h2
                            id="invite-title"
                            className="font-serif text-2xl leading-tight"
                        >
                            Inviter un membre
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            La personne reçoit un lien par courriel, valable 7
                            jours et utilisable une seule fois.
                        </p>

                        <Form
                            {...invite.form(team.slug)}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="mt-4 grid grid-cols-1 items-start gap-4 md:grid-cols-[minmax(0,1fr)_14rem_auto]"
                        >
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                        <Label htmlFor="email">Courriel</Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            required
                                            placeholder="collegue@exemple.ca"
                                        />
                                        <InputError
                                            message={formErrors.email}
                                        />
                                    </div>
                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                        <Label htmlFor="role">Rôle</Label>
                                        <NativeSelect
                                            id="role"
                                            name="role"
                                            defaultValue="developer"
                                            className="w-full"
                                        >
                                            {roles.map((role) => (
                                                <option
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError message={formErrors.role} />
                                    </div>
                                    <Button
                                        type="submit"
                                        size="lg"
                                        className="md:mt-[1.375rem]"
                                        disabled={processing}
                                    >
                                        Envoyer l’invitation
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                )}

                <section aria-label="Membres">
                    <InputError message={errors.role} className="mb-2" />
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full text-left text-sm md:min-w-[40rem]">
                            <caption className="sr-only">
                                Membres de {team.name}
                            </caption>
                            <thead className={head}>
                                <tr>
                                    <th className="px-5 py-3.5 font-normal">
                                        Membre
                                    </th>
                                    <th className="hidden px-3 py-3.5 font-normal md:table-cell">
                                        Courriel
                                    </th>
                                    <th className="px-3 py-3.5 font-normal">
                                        Rôle
                                    </th>
                                    <th className="hidden px-5 py-3.5 font-normal md:table-cell">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {members.map((member) => {
                                    const isSelf =
                                        member.user_id === auth.user.id;

                                    return (
                                        <tr key={member.id}>
                                            <td className="px-5 py-3">
                                                <div className="flex items-center gap-3">
                                                    <MemberAvatar
                                                        userId={member.user_id}
                                                        name={member.name}
                                                    />
                                                    <span className="font-medium break-words">
                                                        {member.name}
                                                        {isSelf && (
                                                            <span className="font-normal text-muted-foreground">
                                                                {' '}
                                                                (vous)
                                                            </span>
                                                        )}
                                                        <span className="block text-xs font-normal break-all text-muted-foreground md:hidden">
                                                            {member.email}
                                                        </span>
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="hidden px-3 py-3 break-all text-muted-foreground md:table-cell">
                                                {member.email}
                                            </td>
                                            <td className="px-3 py-3">
                                                {can.manage &&
                                                !member.last_admin ? (
                                                    <NativeSelect
                                                        aria-label={`Rôle de ${member.name}`}
                                                        value={member.role}
                                                        onChange={(event) =>
                                                            changeRole(
                                                                member,
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    >
                                                        {roles.map((role) => (
                                                            <option
                                                                key={role.value}
                                                                value={
                                                                    role.value
                                                                }
                                                            >
                                                                {role.label}
                                                            </option>
                                                        ))}
                                                    </NativeSelect>
                                                ) : (
                                                    <span className="inline-flex rounded-full bg-secondary px-3 py-1 text-xs font-semibold text-secondary-foreground">
                                                        {member.role_label}
                                                    </span>
                                                )}
                                                <div className="mt-2 md:hidden">
                                                    {member.last_admin ? (
                                                        <span className="text-muted-foreground">
                                                            Dernier
                                                            administrateur
                                                        </span>
                                                    ) : (
                                                        (can.manage ||
                                                            isSelf) && (
                                                            <ConfirmButton
                                                                trigger={
                                                                    <Button
                                                                        variant="link"
                                                                        size="sm"
                                                                        className="h-auto p-0 text-destructive"
                                                                    >
                                                                        {isSelf
                                                                            ? 'Quitter'
                                                                            : 'Retirer'}
                                                                    </Button>
                                                                }
                                                                title={
                                                                    isSelf
                                                                        ? `Quitter ${team.name} ?`
                                                                        : `Retirer ${member.name} ?`
                                                                }
                                                                description="Il faudra une nouvelle invitation pour revenir dans l’équipe."
                                                                confirmLabel={
                                                                    isSelf
                                                                        ? 'Quitter'
                                                                        : 'Retirer'
                                                                }
                                                                onConfirm={() =>
                                                                    remove(
                                                                        member,
                                                                    )
                                                                }
                                                            />
                                                        )
                                                    )}
                                                </div>
                                            </td>
                                            <td className="hidden px-5 py-3 md:table-cell">
                                                {member.last_admin ? (
                                                    <span className="text-muted-foreground">
                                                        Dernier administrateur
                                                    </span>
                                                ) : (
                                                    (can.manage || isSelf) && (
                                                        <ConfirmButton
                                                            trigger={
                                                                <Button
                                                                    variant="link"
                                                                    size="sm"
                                                                    className="h-auto p-0 text-destructive"
                                                                >
                                                                    {isSelf
                                                                        ? 'Quitter'
                                                                        : 'Retirer'}
                                                                </Button>
                                                            }
                                                            title={
                                                                isSelf
                                                                    ? `Quitter ${team.name} ?`
                                                                    : `Retirer ${member.name} ?`
                                                            }
                                                            description="Il faudra une nouvelle invitation pour revenir dans l’équipe."
                                                            confirmLabel={
                                                                isSelf
                                                                    ? 'Quitter'
                                                                    : 'Retirer'
                                                            }
                                                            onConfirm={() =>
                                                                remove(member)
                                                            }
                                                        />
                                                    )
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </section>

                {can.manage && invitations.length > 0 && (
                    <section
                        aria-labelledby="pending-title"
                        className="space-y-3"
                    >
                        <h2
                            id="pending-title"
                            className="font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase"
                        >
                            Invitations en attente
                        </h2>
                        <div className="overflow-x-auto rounded-2xl border bg-card">
                            <table className="w-full text-left text-sm md:min-w-[40rem]">
                                <caption className="sr-only">
                                    Invitations en attente
                                </caption>
                                <thead className={head}>
                                    <tr>
                                        <th className="px-5 py-3.5 font-normal">
                                            Courriel
                                        </th>
                                        <th className="hidden px-3 py-3.5 font-normal md:table-cell">
                                            Rôle
                                        </th>
                                        <th className="hidden px-3 py-3.5 font-normal md:table-cell">
                                            Expire
                                        </th>
                                        <th className="px-5 py-3.5 font-normal">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {invitations.map((invitation) => (
                                        <tr key={invitation.id}>
                                            <td className="px-5 py-3 break-all">
                                                {invitation.email}
                                                <span className="mt-0.5 block text-xs text-muted-foreground md:hidden">
                                                    {invitation.role_label} ·{' '}
                                                    {invitation.expired
                                                        ? 'expirée'
                                                        : invitation.expires_in}
                                                </span>
                                            </td>
                                            <td className="hidden px-3 py-3 md:table-cell">
                                                {invitation.role_label}
                                            </td>
                                            <td className="hidden px-3 py-3 md:table-cell">
                                                <span
                                                    className={cn(
                                                        invitation.expired &&
                                                            'inline-flex rounded-full bg-destructive/10 px-2.5 py-0.5 text-xs font-semibold text-destructive',
                                                    )}
                                                >
                                                    {invitation.expired
                                                        ? 'Expirée'
                                                        : invitation.expires_in}
                                                </span>
                                            </td>
                                            <td className="px-5 py-3">
                                                <div className="flex flex-wrap gap-4">
                                                    <Button
                                                        variant="link"
                                                        size="sm"
                                                        className="h-auto p-0"
                                                        onClick={() =>
                                                            resend(invitation)
                                                        }
                                                    >
                                                        Renvoyer
                                                    </Button>
                                                    <Button
                                                        variant="link"
                                                        size="sm"
                                                        className="h-auto p-0 text-destructive"
                                                        onClick={() =>
                                                            router.delete(
                                                                cancelInvitation.url(
                                                                    {
                                                                        team: team.slug,
                                                                        invitation:
                                                                            invitation.id,
                                                                    },
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Annuler
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}

                {can.manage && (
                    <section
                        aria-labelledby="team-settings"
                        className="rounded-2xl border bg-card p-5"
                    >
                        <h2
                            id="team-settings"
                            className="font-serif text-2xl leading-tight"
                        >
                            Réglages de l’équipe
                        </h2>

                        <Form
                            key={team.name}
                            {...update.form(team.slug)}
                            options={{ preserveScroll: true }}
                            className="mt-4 grid grid-cols-1 items-start gap-3 sm:grid-cols-[minmax(0,1fr)_auto]"
                        >
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid min-w-0 grid-cols-1 gap-2">
                                        <Label htmlFor="team-name">
                                            Nom de l’équipe
                                        </Label>
                                        <Input
                                            id="team-name"
                                            name="name"
                                            defaultValue={team.name}
                                            required
                                            maxLength={60}
                                        />
                                        <InputError message={formErrors.name} />
                                    </div>
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        className="sm:mt-[1.375rem]"
                                        disabled={processing}
                                    >
                                        Renommer
                                    </Button>
                                </>
                            )}
                        </Form>

                        <div className="mt-6 border-t pt-5">
                            <ConfirmButton
                                trigger={
                                    <Button variant="destructive">
                                        Supprimer l’équipe
                                    </Button>
                                }
                                title={`Supprimer ${team.name} ?`}
                                description="L’équipe, ses projets, ses membres et ses invitations seront supprimés. Cette action est définitive."
                                confirmLabel="Supprimer définitivement"
                                onConfirm={() =>
                                    router.delete(destroy.url(team.slug))
                                }
                            />
                        </div>
                    </section>
                )}
            </div>
        </>
    );
}
