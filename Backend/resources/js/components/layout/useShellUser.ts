import { usePage } from '@inertiajs/react';

type SharedProps = {
    auth?: {
        user?: {
            id?: number;
            nombre?: string | null;
            apellido_paterno?: string | null;
        } | null;
    };
};

/** Usuario en sesión compartido por HandleInertiaRequests. */
export default function useShellUser() {
    const page = usePage<SharedProps>();
    const user = page.props.auth?.user ?? null;

    return {
        url: page.url,
        user,
        isAuthenticated: Boolean(user),
        firstName: user?.nombre?.trim() || null,
    };
}
