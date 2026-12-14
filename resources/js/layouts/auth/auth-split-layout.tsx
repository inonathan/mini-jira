import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import ThemeToggle from '@/components/theme-toggle';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

const DEFAULT_HEADLINE = 'Vos sprints, au même endroit.';
const DEFAULT_TAGLINE =
    'Projets, tickets et commentaires pour les équipes de développement.';

/** Page d'authentification : accroche sur fond marine, formulaire sur une carte. */
export default function AuthSplitLayout({
    children,
    title,
    description,
    headline = DEFAULT_HEADLINE,
    tagline = DEFAULT_TAGLINE,
}: AuthLayoutProps) {
    return (
        <div className="relative min-h-svh bg-deep text-white">
            <ThemeToggle className="absolute top-5 right-5 z-10 border-white/20 bg-white/10 text-white hover:bg-white/20" />

            <div className="mx-auto grid grid-cols-1 min-h-svh w-full max-w-[1280px] items-center gap-10 px-6 py-16 lg:grid-cols-2 lg:gap-16 lg:px-12">
                <div className="max-w-lg lg:justify-self-start lg:pl-8">
                    <Link
                        href={home()}
                        className="inline-flex items-center gap-3 rounded-lg focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                    >
                        <AppLogo />
                    </Link>
                    <h2 className="mt-12 font-serif text-4xl leading-[1.05] sm:text-5xl">
                        {headline}
                    </h2>
                    <p className="mt-4 text-sm leading-relaxed text-white/85">
                        {tagline}
                    </p>
                </div>

                <main className="w-full max-w-[504px] justify-self-center rounded-[28px] bg-card p-8 text-card-foreground shadow-2xl shadow-black/40 lg:justify-self-end">
                    <h1 className="font-serif text-3xl leading-tight">
                        {title}
                    </h1>
                    {description && (
                        <p className="mt-1 text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                    <div className="mt-5">{children}</div>
                </main>
            </div>
        </div>
    );
}
