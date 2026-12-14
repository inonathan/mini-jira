import { Link, usePage } from '@inertiajs/react';
import { withProject } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { roles, show } from '@/routes/teams';
import { index as members } from '@/routes/teams/members';

type Tab = 'projects' | 'members' | 'roles';

/** Les trois pages d'une équipe : ses projets, ses membres, ses rôles. */
export default function TeamNav({
    team,
    current,
}: {
    team: string;
    current: Tab;
}) {
    const project = usePage().props.nav?.current?.project?.key ?? null;
    const tabs: { id: Tab; label: string; href: string }[] = [
        { id: 'projects', label: 'Projets', href: show.url(team) },
        { id: 'members', label: 'Membres', href: members.url(team) },
        { id: 'roles', label: 'Rôles', href: roles.url(team) },
    ];

    return (
        <nav aria-label="Pages de l’équipe" className="flex gap-1 border-b">
            {tabs.map((tab) => (
                <Link
                    key={tab.id}
                    href={withProject(tab.href, project)}
                    aria-current={tab.id === current ? 'page' : undefined}
                    className={cn(
                        '-mb-px border-b-2 px-4 py-2 text-sm font-medium',
                        tab.id === current
                            ? 'border-primary text-foreground'
                            : 'border-transparent text-muted-foreground hover:text-foreground',
                    )}
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}
