import type { ReactNode } from 'react';

/** En-tête de page : étiquette mono, titre serif, description et actions. */
export default function PageHeader({
    eyebrow,
    title,
    description,
    actions,
}: {
    eyebrow?: string;
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0 space-y-2">
                {eyebrow && (
                    <p className="font-mono text-[11px] tracking-[0.14em] text-primary uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="font-serif text-4xl leading-none break-words sm:text-5xl">
                    {title}
                </h1>
                {description && (
                    <p className="max-w-2xl text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {actions}
        </header>
    );
}
