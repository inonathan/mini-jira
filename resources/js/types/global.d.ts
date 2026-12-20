import type { Auth } from '@/types/auth';
import type { NavData } from '@/types/nav';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            nav: NavData | null;
            sidebarOpen: boolean;
            canRegister: boolean;
            canTryDemo: boolean;
            demo: { expiresAt: string | null } | null;
            [key: string]: unknown;
        };
    }
}
