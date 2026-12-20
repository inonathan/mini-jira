import { usePage } from '@inertiajs/react';

/** Rappelle au visiteur de la démonstration que son espace est temporaire et limité. */
export function DemoBanner() {
    const { demo } = usePage().props;

    if (!demo) {
        return null;
    }

    const until = demo.expiresAt
        ? new Date(demo.expiresAt).toLocaleTimeString('fr-CA', {
              hour: '2-digit',
              minute: '2-digit',
          })
        : null;

    return (
        <div
            role="status"
            data-test="demo-banner"
            className="border-b bg-amber-50 px-4 py-2 text-center text-xs text-amber-900 dark:bg-amber-950 dark:text-amber-100"
        >
            Mode démonstration : cet espace est temporaire
            {until && ` et sera supprimé vers ${until}`}. Courriels, invitations
            et réglages du compte sont désactivés.
        </div>
    );
}
