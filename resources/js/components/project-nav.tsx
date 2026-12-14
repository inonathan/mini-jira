import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { board, show } from '@/routes/teams/projects';
import { index as sprintsIndex } from '@/routes/teams/projects/sprints';

type Tab = 'list' | 'board' | 'sprints';

/** Navigation entre les trois vues d'un projet. */
export default function ProjectNav({
    team,
    project,
    current,
}: {
    team: string;
    project: string;
    current: Tab;
}) {
    const args = { team, project };
    const tabs: { id: Tab; label: string; href: string }[] = [
        { id: 'list', label: 'Liste', href: show.url(args) },
        { id: 'board', label: 'Tableau', href: board.url(args) },
        { id: 'sprints', label: 'Sprints', href: sprintsIndex.url(args) },
    ];

    return (
        <nav aria-label="Vues du projet" className="flex gap-1 border-b">
            {tabs.map((tab) => (
                <Link
                    key={tab.id}
                    href={tab.href}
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
