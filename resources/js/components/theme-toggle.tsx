import { Moon, Sun } from 'lucide-react';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

/** Bascule clair / sombre (le réglage « Système » reste dans le profil). */
export default function ThemeToggle({ className }: { className?: string }) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const dark = resolvedAppearance === 'dark';

    return (
        <button
            type="button"
            aria-label={
                dark ? 'Passer au thème clair' : 'Passer au thème sombre'
            }
            onClick={() => updateAppearance(dark ? 'light' : 'dark')}
            className={cn(
                'inline-flex size-10 items-center justify-center rounded-xl border bg-card text-foreground hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                className,
            )}
        >
            {dark ? (
                <Sun aria-hidden="true" className="size-4" />
            ) : (
                <Moon aria-hidden="true" className="size-4" />
            )}
        </button>
    );
}
