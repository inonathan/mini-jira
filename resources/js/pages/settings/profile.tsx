import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useRef } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import AppearanceTabs from '@/components/appearance-tabs';
import DeleteUser from '@/components/delete-user';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update as updateNotifications } from '@/routes/notifications';
import { edit as editSecurity } from '@/routes/security';
import { show as showTeam } from '@/routes/teams';
import { send } from '@/routes/verification';
import type { Auth } from '@/types';

type Props = {
    mustVerifyEmail: boolean;
    status?: string;
    passwordRules: string;
    notifications: Record<string, boolean>;
    teams: { name: string; slug: string; role_label: string }[];
    assigned_count: number;
};

const CHOICES: { key: string; label: string; hint: string }[] = [
    {
        key: 'assigned',
        label: 'Un ticket m’est assigné',
        hint: 'Envoyé dès l’assignation.',
    },
    {
        key: 'mentioned',
        label: 'Quelqu’un me mentionne',
        hint: 'Un seul courriel par mention.',
    },
    {
        key: 'commented',
        label: 'Commentaire sur mes tickets',
        hint: 'Tickets qui me sont assignés ou que j’ai créés.',
    },
    {
        key: 'status_changed',
        label: 'Changement de statut',
        hint: 'Sur les tickets que j’ai créés.',
    },
];

function Card({
    title,
    children,
    id,
}: {
    title: string;
    children: React.ReactNode;
    id: string;
}) {
    return (
        <section
            aria-labelledby={id}
            className="rounded-2xl border bg-card p-5"
        >
            <h2 id={id} className="font-serif text-2xl leading-tight">
                {title}
            </h2>
            <div className="mt-4">{children}</div>
        </section>
    );
}

export default function Profile({
    mustVerifyEmail,
    status,
    passwordRules,
    notifications,
    teams,
    assigned_count,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <>
            <Head title="Profil" />

            <div className="mx-auto w-full max-w-6xl space-y-5 p-4 md:p-8">
                <PageHeader
                    eyebrow="Compte"
                    title="Profil et notifications"
                    description="Les courriels partent en file d’attente. Choisissez ceux que vous voulez recevoir."
                />

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[repeat(2,minmax(0,1fr))]">
                    <div className="grid grid-cols-1 gap-5">
                        <Card id="info-title" title="Informations">
                            <Form
                                {...ProfileController.update.form()}
                                options={{ preserveScroll: true }}
                                className="grid grid-cols-1 gap-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="name">
                                                Nom complet
                                            </Label>
                                            <Input
                                                id="name"
                                                defaultValue={auth.user.name}
                                                name="name"
                                                required
                                                autoComplete="name"
                                            />
                                            <InputError message={errors.name} />
                                        </div>

                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="email">
                                                Courriel
                                            </Label>
                                            <Input
                                                id="email"
                                                type="email"
                                                defaultValue={auth.user.email}
                                                name="email"
                                                required
                                                autoComplete="username"
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>

                                        {mustVerifyEmail &&
                                            auth.user.email_verified_at ===
                                                null && (
                                                <p className="text-sm text-muted-foreground">
                                                    Votre adresse n’est pas
                                                    vérifiée.{' '}
                                                    <Link
                                                        href={send()}
                                                        as="button"
                                                        className="text-foreground underline underline-offset-4"
                                                    >
                                                        Renvoyer le courriel de
                                                        vérification.
                                                    </Link>
                                                    {status ===
                                                        'verification-link-sent' && (
                                                        <span className="mt-2 block font-medium text-green-700">
                                                            Un nouveau lien de
                                                            vérification a été
                                                            envoyé.
                                                        </span>
                                                    )}
                                                </p>
                                            )}

                                        <Button
                                            size="lg"
                                            disabled={processing}
                                            data-test="update-profile-button"
                                        >
                                            Enregistrer
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </Card>

                        <Card id="password-title" title="Mot de passe">
                            <Form
                                {...SecurityController.update.form()}
                                options={{ preserveScroll: true }}
                                resetOnError={[
                                    'password',
                                    'password_confirmation',
                                    'current_password',
                                ]}
                                resetOnSuccess
                                onError={(errors) => {
                                    if (errors.password) {
                                        passwordInput.current?.focus();
                                    }

                                    if (errors.current_password) {
                                        currentPasswordInput.current?.focus();
                                    }
                                }}
                                className="grid grid-cols-1 gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="current_password">
                                                Mot de passe actuel
                                            </Label>
                                            <PasswordInput
                                                id="current_password"
                                                ref={currentPasswordInput}
                                                name="current_password"
                                                autoComplete="current-password"
                                            />
                                            <InputError
                                                message={
                                                    errors.current_password
                                                }
                                            />
                                        </div>

                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="password">
                                                Nouveau mot de passe
                                            </Label>
                                            <PasswordInput
                                                id="password"
                                                ref={passwordInput}
                                                name="password"
                                                autoComplete="new-password"
                                                passwordrules={passwordRules}
                                            />
                                            <InputError
                                                message={errors.password}
                                            />
                                        </div>

                                        <div className="grid grid-cols-1 gap-2">
                                            <Label htmlFor="password_confirmation">
                                                Confirmer
                                            </Label>
                                            <PasswordInput
                                                id="password_confirmation"
                                                name="password_confirmation"
                                                autoComplete="new-password"
                                                passwordrules={passwordRules}
                                            />
                                            <InputError
                                                message={
                                                    errors.password_confirmation
                                                }
                                            />
                                        </div>

                                        <Button
                                            variant="outline"
                                            size="lg"
                                            disabled={processing}
                                            data-test="update-password-button"
                                        >
                                            Mettre à jour
                                        </Button>

                                        <p className="text-sm text-muted-foreground">
                                            Authentification à deux facteurs et
                                            clés d’accès :{' '}
                                            <Link
                                                href={editSecurity()}
                                                className="text-primary underline underline-offset-4"
                                            >
                                                réglages de sécurité
                                            </Link>
                                            .
                                        </p>
                                    </>
                                )}
                            </Form>
                        </Card>
                    </div>

                    <div className="grid grid-cols-1 gap-5">
                        <Card id="appearance-title" title="Apparence">
                            <AppearanceTabs className="flex w-full" />
                        </Card>

                        <Card id="mail-title" title="Courriels">
                            <Form
                                {...updateNotifications.form()}
                                options={{ preserveScroll: true }}
                                className="grid grid-cols-1 gap-4"
                            >
                                {({ processing }) => (
                                    <>
                                        <ul className="grid grid-cols-1 gap-3">
                                            {CHOICES.map((choice) => (
                                                <li key={choice.key}>
                                                    <label className="flex cursor-pointer items-start gap-3">
                                                        <input
                                                            type="checkbox"
                                                            name={choice.key}
                                                            value="1"
                                                            defaultChecked={
                                                                notifications[
                                                                    choice.key
                                                                ]
                                                            }
                                                            className="mt-0.5 size-5 shrink-0 accent-primary"
                                                        />
                                                        <span>
                                                            <span className="block text-sm font-medium">
                                                                {choice.label}
                                                            </span>
                                                            <span className="block text-xs text-muted-foreground">
                                                                {choice.hint}
                                                            </span>
                                                        </span>
                                                    </label>
                                                </li>
                                            ))}
                                        </ul>
                                        <div>
                                            <Button
                                                size="lg"
                                                disabled={processing}
                                            >
                                                Enregistrer les préférences
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Card>

                        <Card id="teams-title" title="Mes équipes">
                            {teams.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Vous ne faites partie d’aucune équipe.
                                </p>
                            ) : (
                                <ul className="grid grid-cols-1 gap-3">
                                    {teams.map((team) => (
                                        <li
                                            key={team.slug}
                                            className="flex items-center justify-between gap-3"
                                        >
                                            <Link
                                                href={showTeam(team.slug)}
                                                className="min-w-0 break-words hover:underline"
                                            >
                                                {team.name}
                                            </Link>
                                            <span className="shrink-0 rounded-full bg-secondary px-3 py-1 text-xs font-semibold text-secondary-foreground">
                                                {team.role_label}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Card>
                    </div>
                </div>

                <DeleteUser assignedCount={assigned_count} />
            </div>
        </>
    );
}
