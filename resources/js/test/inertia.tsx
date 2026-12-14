import type { FormHTMLAttributes, ReactNode } from 'react';

type FormState = { processing: boolean; errors: Record<string, string> };

type FormProps = Omit<FormHTMLAttributes<HTMLFormElement>, 'children'> & {
    children: ReactNode | ((state: FormState) => ReactNode);
    resetOnSuccess?: boolean;
    options?: unknown;
    onSuccess?: () => void;
};

/**
 * Remplaçant minimal du composant Form d'Inertia : un vrai <form>, sans réseau.
 * Les erreurs de validation peuvent être injectées pour tester leur affichage.
 */
export function makeForm(errors: Record<string, string> = {}) {
    return function TestForm({
        children,
        resetOnSuccess,
        options,
        onSuccess,
        ...props
    }: FormProps) {
        void resetOnSuccess;
        void options;
        void onSuccess;

        return (
            <form {...props}>
                {typeof children === 'function'
                    ? children({ processing: false, errors })
                    : children}
            </form>
        );
    };
}

/** Route Wayfinder factice : mêmes méthodes, adresses prévisibles. */
export function fakeRoute(path: string) {
    const route = (args?: unknown) => ({ url: path, args });

    return Object.assign(route, {
        url: (args?: Record<string, unknown>) =>
            args && 'attachment' in args
                ? `${path}/${String(args.attachment)}`
                : path,
        form: () => ({ action: path, method: 'post' as const }),
    });
}
