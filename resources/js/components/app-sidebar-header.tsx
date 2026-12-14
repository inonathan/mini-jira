import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import ThemeToggle from '@/components/theme-toggle';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useInitials } from '@/hooks/use-initials';
import { avatarColor } from '@/lib/avatar';
import { cn } from '@/lib/utils';
import { board, show as showProject } from '@/routes/teams/projects';
import { create as createTicket } from '@/routes/teams/projects/tickets';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/** Barre du haut : projet courant, bascule de thème, vues et action principale. */
export function AppSidebarHeader({
    // Conservé pour les pages qui renseignent encore un fil d'Ariane.
    breadcrumbs: _breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const page = usePage();
    const nav = page.props.nav;
    const getInitials = useInitials();
    const current = nav?.current ?? null;
    const project = current?.project ?? null;
    const team = current?.team.slug ?? null;
    const path = page.url.split('?')[0];

    const args = project && team ? { team, project: project.key } : null;
    const onBoard = args !== null && path === board.url(args);
    const onList = args !== null && path === showProject.url(args);

    return (
        <header className="flex min-h-14 shrink-0 flex-wrap items-center gap-3 border-b bg-card px-4 py-2 md:px-6">
            <SidebarTrigger className="-ml-1 md:hidden" />

            <div className="min-w-0 flex-1 leading-tight">
                {project ? (
                    <>
                        <p className="truncate text-sm font-medium">
                            {project.name}
                            <span className="ml-1.5 font-mono text-[10px] tracking-[0.1em] text-muted-foreground">
                                {project.key}
                            </span>
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                            {current?.team.name}
                            {nav?.sprint ? ` · ${nav.sprint.name}` : ''}
                        </p>
                    </>
                ) : (
                    <p className="truncate text-sm text-muted-foreground">
                        {current?.team.name ?? 'Espace Atelier'}
                    </p>
                )}
            </div>

            <ThemeToggle className="size-9" />

            {args && (onBoard || onList) && (
                <div
                    role="group"
                    aria-label="Vue des tickets"
                    className="inline-flex rounded-full border bg-card p-0.5 text-xs font-medium"
                >
                    {[
                        { label: 'Kanban', href: board.url(args), on: onBoard },
                        {
                            label: 'Liste',
                            href: showProject.url(args),
                            on: onList,
                        },
                    ].map((view) => (
                        <Link
                            key={view.label}
                            href={view.href}
                            prefetch
                            aria-current={view.on ? 'page' : undefined}
                            className={cn(
                                'rounded-full px-3.5 py-1.5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                view.on
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {view.label}
                        </Link>
                    ))}
                </div>
            )}

            {current && current.members.length > 0 && (
                <ul
                    aria-label="Membres de l'équipe"
                    className="hidden items-center sm:flex"
                >
                    {current.members.map((member, index) => (
                        <li
                            key={member.id}
                            title={member.name}
                            className={cn(
                                'flex size-7 items-center justify-center rounded-full border-2 border-card text-[10px] font-semibold text-white',
                                index > 0 && '-ml-2',
                            )}
                            style={{ backgroundColor: avatarColor(member.id) }}
                        >
                            {getInitials(member.name)}
                        </li>
                    ))}
                </ul>
            )}

            {args && current?.can_create && (
                <Button asChild size="sm">
                    <Link href={createTicket.url(args)}>
                        <Plus aria-hidden="true" />
                        Nouveau ticket
                    </Link>
                </Button>
            )}
        </header>
    );
}
