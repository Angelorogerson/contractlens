import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            sourceUrl: string | null;
            auth: Auth;
            sidebarOpen: boolean;
            sidebarApis: { name: string; slug: string }[];
            sidebarApisMore: boolean;
            /** Funktion 10: once-Prop – Jobs warten, aber kein Worker-Lebenszeichen seit > 2 min */
            workerMissing?: boolean;
            [key: string]: unknown;
        };
    }
}
