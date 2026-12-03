import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';
import OfflineBanner from './components/OfflineBanner';
import Toaster from './components/Toaster';
import { setupPwa } from './lib/pwa';

const appName = import.meta.env.VITE_APP_NAME || 'Mercadi-yos';

const pages = import.meta.glob<{
    default: ComponentType<Record<string, unknown>>;
}>('./pages/**/*.tsx');

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

setupPwa();

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        const module = await pages[`./pages/${name}.tsx`]();
        const Page = module.default;
        const WithAppChrome = (props: Record<string, unknown>) => (
            <>
                <OfflineBanner />
                <Page {...props} />
                <Toaster />
            </>
        );

        return WithAppChrome;
    },
    defaults: {
        // Transición suave entre pantallas en navegadores compatibles.
        visitOptions: (_href, options) =>
            options.method === 'get' && !prefersReducedMotion()
                ? { viewTransition: true }
                : {},
    },
    progress: {
        color: '#bd4f37',
        delay: 120,
    },
});
