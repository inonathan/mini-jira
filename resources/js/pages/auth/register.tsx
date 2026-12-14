import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
};

export default function Register({ passwordRules }: Props) {
    return (
        <>
            <Head title="Inscription" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid grid-cols-1 gap-6">
                            <div className="grid grid-cols-1 gap-2">
                                <Label htmlFor="name">Nom</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Nom complet"
                                />
                                <InputError
                                    message={errors.name}
                                    className="mt-2"
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-2">
                                <Label htmlFor="email">Adresse courriel</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="courriel@exemple.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid grid-cols-1 gap-2">
                                <Label htmlFor="team_name">
                                    Nom de votre équipe (facultatif)
                                </Label>
                                <Input
                                    id="team_name"
                                    type="text"
                                    maxLength={60}
                                    tabIndex={3}
                                    autoComplete="organization"
                                    name="team_name"
                                    placeholder="Équipe Produit"
                                />
                                <InputError message={errors.team_name} />
                            </div>

                            <div className="grid grid-cols-1 gap-2">
                                <Label htmlFor="password">Mot de passe</Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    name="password"
                                    placeholder="Mot de passe"
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid grid-cols-1 gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirmer le mot de passe
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    required
                                    tabIndex={5}
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder="Confirmer le mot de passe"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 w-full"
                                tabIndex={6}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Créer le compte
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Déjà un compte ?{' '}
                            <TextLink href={login()} tabIndex={7}>
                                Se connecter
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Inscription',
    description: 'Un courriel de vérification vous sera envoyé.',
    headline: 'Créez votre espace en une minute.',
    tagline: 'Le créateur d’une équipe en devient l’administrateur.',
};
