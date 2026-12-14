import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** État vide ou erreur : un grand chiffre, ce qui se passe, et une action. */
export default function EmptyState({
    figure = '0',
    title,
    description,
    action,
    className,
}: {
    figure?: string;
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-start gap-2 rounded-2xl border bg-card p-8',
                className,
            )}
        >
            <p
                aria-hidden="true"
                className="font-serif text-6xl leading-none text-foreground"
            >
                {figure}
            </p>
            <h2 className="mt-3 text-base font-semibold">{title}</h2>
            {description && (
                <p className="max-w-md text-sm text-muted-foreground">
                    {description}
                </p>
            )}
            {action && <div className="mt-3">{action}</div>}
        </div>
    );
}
