import { Head } from '@inertiajs/react';
import { Check, Minus } from 'lucide-react';
import MemberAvatar from '@/components/member-avatar';
import PageHeader from '@/components/page-header';
import TeamNav from '@/components/team-nav';
import { cn } from '@/lib/utils';

type RoleData = {
    value: string;
    label: string;
    description: string;
    members: { id: number; name: string }[];
};

type Permission = {
    key: string;
    label: string;
    hint: string;
    roles: string[];
};

type Props = {
    team: { name: string; slug: string };
    my_role: string | null;
    roles: RoleData[];
    permissions: Permission[];
};

export default function TeamRoles({
    team,
    my_role,
    roles,
    permissions,
}: Props) {
    return (
        <>
            <Head title={`Rôles de ${team.name}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <PageHeader
                    eyebrow={`Équipe · ${team.name}`}
                    title="Rôles et permissions"
                    description="Trois rôles, une seule règle : chacun voit les tickets de ses équipes et n’agit que dans le périmètre de son rôle."
                />

                <TeamNav team={team.slug} current="roles" />

                <ul className="grid grid-cols-1 gap-4 md:grid-cols-[repeat(3,minmax(0,1fr))]">
                    {roles.map((role) => (
                        <li
                            key={role.value}
                            className={cn(
                                'flex flex-col gap-3 rounded-2xl border bg-card p-5',
                                role.value === my_role && 'border-primary',
                            )}
                        >
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="flex items-center gap-2 font-semibold">
                                    <span
                                        aria-hidden="true"
                                        className="size-2 rounded-full bg-primary"
                                    />
                                    {role.label}
                                </h2>
                                {role.value === my_role && (
                                    <span className="rounded-md bg-secondary px-2 py-1 font-mono text-[10px] tracking-[0.14em] text-secondary-foreground uppercase">
                                        Votre rôle
                                    </span>
                                )}
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {role.description}
                            </p>
                            <ul
                                aria-label={`Personnes ${role.label.toLowerCase()}`}
                                className="mt-auto flex flex-wrap gap-2"
                            >
                                {role.members.map((member) => (
                                    <li
                                        key={member.id}
                                        className="flex max-w-full items-center gap-2 rounded-full border bg-background py-1 pr-3 pl-1 text-xs"
                                    >
                                        <MemberAvatar
                                            userId={member.id}
                                            name={member.name}
                                            className="size-6 text-[10px]"
                                        />
                                        <span className="truncate">
                                            {member.name}
                                        </span>
                                    </li>
                                ))}
                                {role.members.length === 0 && (
                                    <li className="text-xs text-muted-foreground">
                                        Personne pour l’instant.
                                    </li>
                                )}
                            </ul>
                        </li>
                    ))}
                </ul>

                <div className="overflow-x-auto rounded-2xl border bg-card">
                    <table className="w-full min-w-[24rem] text-left text-sm sm:min-w-[38rem]">
                        <caption className="sr-only">
                            Permissions de chaque rôle
                        </caption>
                        <thead className="border-b font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
                            <tr>
                                <th
                                    scope="col"
                                    className="px-5 py-3.5 font-normal"
                                >
                                    Permission
                                </th>
                                {roles.map((role) => (
                                    <th
                                        key={role.value}
                                        scope="col"
                                        className="px-3 py-3.5 text-center font-normal"
                                    >
                                        {role.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {permissions.map((permission) => (
                                <tr key={permission.key}>
                                    <th
                                        scope="row"
                                        className="px-5 py-3 font-normal"
                                    >
                                        <span className="block font-medium">
                                            {permission.label}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {permission.hint}
                                        </span>
                                    </th>
                                    {roles.map((role) => {
                                        const allowed =
                                            permission.roles.includes(
                                                role.value,
                                            );

                                        return (
                                            <td
                                                key={role.value}
                                                className="px-3 py-3 text-center"
                                            >
                                                {allowed ? (
                                                    <Check
                                                        aria-hidden="true"
                                                        className="mx-auto size-4 text-green-700 dark:text-green-400"
                                                    />
                                                ) : (
                                                    <Minus
                                                        aria-hidden="true"
                                                        className="mx-auto size-4 text-muted-foreground"
                                                    />
                                                )}
                                                <span className="sr-only">
                                                    {allowed ? 'Oui' : 'Non'}
                                                </span>
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <p className="text-sm text-muted-foreground">
                    Règle d’équipe : un membre ne voit que les projets de ses
                    équipes. Une personne extérieure ne sait même pas qu’une
                    équipe existe.
                </p>
            </div>
        </>
    );
}
