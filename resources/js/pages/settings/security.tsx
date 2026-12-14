import { Head, Link } from '@inertiajs/react';
import { edit } from '@/routes/security';
import { edit as editProfile } from '@/routes/profile';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';

// oxfmt-ignore
type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

export default function Security(props: Props) {
    return (
        <>
            <Head title="Sécurité" />

            <h1 className="sr-only">Sécurité</h1>

            <p className="text-sm text-muted-foreground">
                Le mot de passe se change dans le{' '}
                <Link
                    href={editProfile()}
                    className="text-primary underline underline-offset-4"
                >
                    profil
                </Link>
                .
            </p>

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />

            <ManagePasskeys
                canManagePasskeys={props.canManagePasskeys}
                passkeys={props.passkeys}
            />
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Sécurité',
            href: edit(),
        },
    ],
};
