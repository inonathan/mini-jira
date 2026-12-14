import { Link, usePage } from '@inertiajs/react';
import {
    FolderOpen,
    LayoutGrid,
    type LucideIcon,
    Flag,
    Rows3,
    ShieldCheck,
    Tag,
    User,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Sidebar } from '@/components/ui/sidebar';
import { UserCard } from '@/components/user-card';
import { cn } from '@/lib/utils';
import { index as projectsIndex } from '@/routes/projects';
import {
    index as teamsIndex,
    roles as teamRoles,
    show as showTeam,
} from '@/routes/teams';
import { board, settings, show as showProject } from '@/routes/teams/projects';
import { index as sprintsIndex } from '@/routes/teams/projects/sprints';
import { edit as editProfile } from '@/routes/profile';

type Item = {
    title: string;
    href: string;
    icon: LucideIcon;
    /** Le lien est actif quand l'adresse courante commence par l'un de ces préfixes. */
    match: string[];
    exact?: boolean;
};

function pathOf(url: string): string {
    return url.split('?')[0];
}

export function AppSidebar() {
    const page = usePage();
    const nav = page.props.nav;
    const current = nav?.current ?? null;
    const project = current?.project ?? null;
    const team = current?.team.slug ?? null;
    const path = pathOf(page.url);

    const items: Item[] = [];

    if (project && team) {
        const args = { team, project: project.key };

        items.push(
            {
                title: 'Tableau',
                href: board.url(args),
                icon: LayoutGrid,
                match: [board.url(args)],
            },
            {
                title: 'Tickets',
                href: showProject.url(args),
                icon: Rows3,
                match: [showProject.url(args)],
                exact: true,
            },
        );
    }

    items.push({
        title: 'Projets',
        href: projectsIndex.url(),
        icon: FolderOpen,
        match: [projectsIndex.url()],
        exact: true,
    });

    if (project && team) {
        const args = { team, project: project.key };

        items.push({
            title: 'Sprints',
            href: sprintsIndex.url(args),
            icon: Flag,
            match: [sprintsIndex.url(args)],
        });

        // Les développeurs ne gèrent pas les étiquettes : le lien mènerait à un refus.
        if (current?.role?.value !== 'developer') {
            items.push({
                title: 'Étiquettes',
                href: settings.url(args),
                icon: Tag,
                match: [settings.url(args)],
            });
        }
    }

    if (team) {
        items.push({
            title: 'Membres',
            href: showTeam.url(team),
            icon: Users,
            match: [showTeam.url(team)],
            exact: true,
        });
        items.push({
            title: 'Rôles',
            href: teamRoles.url(team),
            icon: ShieldCheck,
            match: [teamRoles.url(team)],
            exact: true,
        });
    }

    items.push({
        title: 'Profil',
        href: editProfile.url(),
        icon: User,
        match: ['/settings'],
    });

    const isActive = (item: Item) =>
        item.match.some((prefix) =>
            item.exact ? path === prefix : path.startsWith(prefix),
        );

    return (
        <Sidebar collapsible="offcanvas" variant="sidebar">
            <div className="flex h-full flex-col gap-1 overflow-y-auto bg-sidebar px-3.5 py-5 text-sidebar-foreground">
                <Link
                    href={teamsIndex.url()}
                    prefetch
                    className="flex items-center gap-3 px-1 pb-4 text-white focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                >
                    <AppLogo />
                </Link>

                <nav
                    aria-label="Navigation principale"
                    className="grid grid-cols-1 gap-1"
                >
                    {items.map((item) => {
                        const active = isActive(item);

                        return (
                            <Link
                                key={item.title}
                                href={item.href}
                                prefetch
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-9 items-center gap-2.5 rounded-xl px-3 text-[13px] font-medium focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none',
                                    active
                                        ? 'bg-sidebar-accent text-white'
                                        : 'hover:bg-sidebar-accent/60 hover:text-white',
                                )}
                            >
                                <item.icon
                                    aria-hidden="true"
                                    className="size-[15px] shrink-0"
                                />
                                {item.title}
                            </Link>
                        );
                    })}
                </nav>

                {nav && nav.projects.length > 0 && (
                    <section aria-label="Projets" className="mt-5">
                        <p className="px-3 pb-2 font-mono text-[10px] tracking-[0.14em] uppercase">
                            Projets
                        </p>
                        <ul className="grid grid-cols-1 gap-0.5">
                            {nav.projects.map((item) => {
                                const isCurrent = item.key === project?.key;
                                const args = {
                                    team: item.team,
                                    project: item.key,
                                };

                                return (
                                    <li key={item.id}>
                                        <Link
                                            href={board.url(args)}
                                            prefetch
                                            className={cn(
                                                'flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-[13px] focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none',
                                                isCurrent
                                                    ? 'bg-sidebar-accent text-white'
                                                    : 'hover:bg-sidebar-accent/60 hover:text-white',
                                            )}
                                        >
                                            {isCurrent ? (
                                                <span className="flex min-w-0 items-start gap-2">
                                                    <span
                                                        aria-hidden="true"
                                                        className="mt-1.5 size-1.5 shrink-0 rounded-full bg-white"
                                                    />
                                                    <span className="min-w-0">
                                                        <span className="block font-medium break-words">
                                                            {item.name}
                                                        </span>
                                                        <span className="font-mono text-[10px] tracking-[0.1em] uppercase">
                                                            {item.key}
                                                        </span>
                                                    </span>
                                                </span>
                                            ) : (
                                                <>
                                                    <span className="min-w-0 break-words">
                                                        {item.name}
                                                    </span>
                                                    <span className="font-mono text-[11px]">
                                                        {item.open_count}
                                                    </span>
                                                </>
                                            )}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </section>
                )}

                {nav?.sprint && (
                    <section
                        aria-label="Sprint en cours"
                        className="mt-4 rounded-2xl bg-sidebar-accent/60 px-3.5 py-3 text-white"
                    >
                        <div className="flex items-baseline justify-between gap-2">
                            <span className="text-[13px] font-medium">
                                {nav.sprint.name}
                            </span>
                            <span className="font-mono text-[10px] tracking-[0.08em] uppercase">
                                {nav.sprint.days_left} j restants
                            </span>
                        </div>
                        <div
                            role="progressbar"
                            aria-label="Avancement du sprint"
                            aria-valuemin={0}
                            aria-valuemax={nav.sprint.total}
                            aria-valuenow={nav.sprint.done}
                            className="mt-2.5 h-1 overflow-hidden rounded-full bg-white/20"
                        >
                            <div
                                className="h-full rounded-full bg-white"
                                style={{
                                    width: `${nav.sprint.total === 0 ? 0 : Math.round((nav.sprint.done / nav.sprint.total) * 100)}%`,
                                }}
                            />
                        </div>
                        <p className="mt-2 font-mono text-[10px] tracking-[0.08em] uppercase">
                            {nav.sprint.done} / {nav.sprint.total} terminés
                        </p>
                    </section>
                )}

                <div className="mt-auto pt-5">
                    <UserCard />
                </div>
            </div>
        </Sidebar>
    );
}
