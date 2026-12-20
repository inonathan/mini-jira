import { Head, Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, canRegister } = usePage().props;

    return (
        <>
            <Head title="Accueil" />

            <main className="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
                <h1 className="font-serif text-6xl">Mini-Jira</h1>
                <p className="max-w-md text-muted-foreground">
                    Projets, tickets, sprints et commentaires pour les équipes
                    de développement.
                </p>
                <div className="flex gap-3">
                    {auth.user ? (
                        <Button asChild>
                            <Link href={dashboard()}>Ouvrir mes équipes</Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild>
                                <Link href={login()}>Se connecter</Link>
                            </Button>
                            {canRegister && (
                                <Button asChild variant="secondary">
                                    <Link href={register()}>
                                        Créer un compte
                                    </Link>
                                </Button>
                            )}
                        </>
                    )}
                </div>
            </main>
        </>
    );
}
