import { toast } from './toast';

/**
 * Integración PWA: registro del service worker, aviso de nueva versión e
 * instalación. Se importa una sola vez desde app.tsx.
 */

type BeforeInstallPromptEvent = Event & {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
};

let deferredPrompt: BeforeInstallPromptEvent | null = null;
const installListeners = new Set<() => void>();

function notifyInstall() {
    installListeners.forEach((listener) => listener());
}

export function isStandalone(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    return (
        window.matchMedia?.('(display-mode: standalone)').matches ||
        (navigator as Navigator & { standalone?: boolean }).standalone === true
    );
}

export function isIos(): boolean {
    if (typeof navigator === 'undefined') {
        return false;
    }

    return (
        /iphone|ipad|ipod/i.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
    );
}

export function canPromptInstall(): boolean {
    return deferredPrompt !== null && !isStandalone();
}

export function subscribeInstall(listener: () => void) {
    installListeners.add(listener);

    return () => {
        installListeners.delete(listener);
    };
}

export async function promptInstall(): Promise<boolean> {
    if (!deferredPrompt) {
        return false;
    }

    const event = deferredPrompt;
    deferredPrompt = null;
    notifyInstall();
    await event.prompt();
    const choice = await event.userChoice;

    return choice.outcome === 'accepted';
}

/** Borra las páginas guardadas sin conexión (al cerrar sesión). */
export function clearOfflinePages() {
    navigator.serviceWorker?.controller?.postMessage({ type: 'CLEAR_PAGES' });
}

export function setupPwa() {
    if (typeof window === 'undefined') {
        return;
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event as BeforeInstallPromptEvent;
        notifyInstall();
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        notifyInstall();
        toast.success('Mercadi-yos quedó instalada en tu dispositivo.');
    });

    // En desarrollo (servidor de Vite) no se registra: evita servir
    // recursos viejos mientras se edita el código.
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('/sw.js', { scope: '/' })
            .then((registration) => {
                const offerUpdate = (worker: ServiceWorker) => {
                    toast.info('Hay una nueva versión de Mercadi-yos.', {
                        duration: null,
                        action: {
                            label: 'Actualizar',
                            onClick: () =>
                                worker.postMessage({ type: 'SKIP_WAITING' }),
                        },
                    });
                };

                if (
                    registration.waiting &&
                    navigator.serviceWorker.controller
                ) {
                    offerUpdate(registration.waiting);
                }

                registration.addEventListener('updatefound', () => {
                    const worker = registration.installing;

                    worker?.addEventListener('statechange', () => {
                        if (
                            worker.state === 'installed' &&
                            navigator.serviceWorker.controller
                        ) {
                            offerUpdate(worker);
                        }
                    });
                });
            })
            .catch((error) => {
                console.error('No se pudo registrar el service worker', error);
            });

        let reloading = false;
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (reloading) {
                return;
            }

            reloading = true;
            window.location.reload();
        });
    });
}
