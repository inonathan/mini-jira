import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Props = { status: number; message?: string | null };

const COPY: Record<number, { title: string; text: string }> = {
    403: {
        title: 'Accès refusé',
        text: 'Votre rôle ne permet pas d’ouvrir cette page.',
    },
    404: {
        title: 'Page introuvable',
        text: 'Cette page n’existe pas ou a été supprimée.',
    },
    500: {
        title: 'Erreur du serveur',
        text: 'L’incident est enregistré. Réessayez dans un instant.',
    },
    503: {
        title: 'Service indisponible',
        text: 'Une mise à jour est en cours. Réessayez dans quelques minutes.',
    },
};

/** Page d'erreur autonome : elle ne dépend ni du menu ni de la session. */
export default function ErrorPage({ status, message }: Props) {
    const copy = COPY[status] ?? COPY[500];
    const retry = status >= 500;

    return (
        <>
            <Head title={copy.title} />

            <main className="flex min-h-svh items-center justify-center bg-background p-6">
                <div className="w-full max-w-md rounded-3xl border bg-card p-8 shadow-xs">
                    <p className="font-mono text-[11px] tracking-[0.14em] text-primary uppercase">
                        Atelier · mini-jira
                    </p>
                    <p className="mt-6 font-serif text-7xl leading-none">
                        {status}
                    </p>
                    <h1 className="mt-4 text-lg font-semibold">{copy.title}</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {message || copy.text}
                    </p>
                    <div className="mt-6 flex flex-wrap gap-2">
                        {retry ? (
                            <Button onClick={() => window.location.reload()}>
                                Réessayer
                            </Button>
                        ) : (
                            <Button asChild>
                                <Link href={dashboard()}>
                                    Retour à l’accueil
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            </main>
        </>
    );
}
