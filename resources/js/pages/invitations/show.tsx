import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { login, logout, register } from '@/routes';
import { accept } from '@/routes/invitations';
import { index } from '@/routes/teams';

type Props = {
    token: string;
    invitation: { team: string; email: string; role: string } | null;
    matches: boolean;
};

export default function InvitationShow({ token, invitation, matches }: Props) {
    const { auth, errors, canRegister } = usePage().props;

    setLayoutProps({
        title: invitation
            ? `Rejoindre ${invitation.team}`
            : 'Invitation non valide',
        description: invitation
            ? `Invitation envoyée à ${invitation.email}, rôle : ${invitation.role}.`
            : 'Ce lien a expiré, a déjà été utilisé ou a été annulé.',
        headline: 'Vous êtes attendu dans l’équipe.',
        tagline: 'L’invitation expire après 7 jours et ne sert qu’une fois.',
    });

    return (
        <>
            <Head title="Invitation" />

            <div className="space-y-4 text-center">
                <InputError message={errors.invitation} />

                {!invitation && (
                    <TextLink href={index()}>Voir mes équipes</TextLink>
                )}

                {invitation && matches && (
                    <Form {...accept.form(token)}>
                        {({ processing }) => (
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                Accepter l’invitation
                            </Button>
                        )}
                    </Form>
                )}

                {invitation && !auth.user && (
                    <>
                        {canRegister ? (
                            <>
                                <Button asChild className="w-full">
                                    <Link href={register()}>
                                        Créer un compte
                                    </Link>
                                </Button>
                                <p className="text-sm text-muted-foreground">
                                    Vous avez déjà un compte ?{' '}
                                    <TextLink href={login()}>
                                        Se connecter
                                    </TextLink>
                                </p>
                            </>
                        ) : (
                            <>
                                <Button asChild className="w-full">
                                    <Link href={login()}>Se connecter</Link>
                                </Button>
                                <p className="text-sm text-muted-foreground">
                                    Les inscriptions sont fermées :
                                    connectez-vous avec un compte existant à
                                    l’adresse invitée.
                                </p>
                            </>
                        )}
                    </>
                )}

                {invitation && auth.user && !matches && (
                    <p className="text-sm text-muted-foreground">
                        Vous êtes connecté avec {auth.user.email}.{' '}
                        <TextLink href={logout()} as="button">
                            Se déconnecter
                        </TextLink>{' '}
                        puis rouvrez le lien du courriel.
                    </p>
                )}
            </div>
        </>
    );
}
