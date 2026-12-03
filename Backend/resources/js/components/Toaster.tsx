import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { dismissToast, subscribeToasts, toast } from '../lib/toast';
import type { ToastItem } from '../lib/toast';
import Icon from './ui/Icon';

type FlashProps = {
    success?: string | null;
    error?: string | null;
};

function showFlash(props: FlashProps | undefined) {
    if (props?.success) {
        toast.success(props.success);
    }

    if (props?.error) {
        toast.error(props.error);
    }
}

/**
 * Notificaciones globales. Convierte los mensajes flash del backend
 * (`success`, `error`) en toasts y muestra los que se emitan con `toast.*`.
 * Sustituye al banner FlashError y a los avisos de éxito de cada página.
 */
export default function Toaster() {
    const { props } = usePage<FlashProps>();
    const [items, setItems] = useState<ToastItem[]>([]);

    useEffect(() => subscribeToasts(setItems), []);

    // Mensajes de la carga inicial de la página.
    useEffect(() => {
        showFlash(props);
        // Solo en el montaje: las visitas siguientes llegan por el evento.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        const offNavigate = router.on('navigate', (event) => {
            showFlash(event.detail.page.props as FlashProps);
        });
        const offNetwork = router.on('networkError', () => {
            toast.error(
                'No hay conexión. Revisa tu internet e inténtalo de nuevo.',
                { duration: 6000 },
            );
        });

        return () => {
            offNavigate();
            offNetwork();
        };
    }, []);

    return (
        <div className="toast-region" aria-live="polite">
            {items.map((item) => (
                <ToastCard key={item.id} item={item} />
            ))}
        </div>
    );
}

function ToastCard({ item }: { item: ToastItem }) {
    useEffect(() => {
        if (item.duration === null) {
            return;
        }

        const timer = window.setTimeout(
            () => dismissToast(item.id),
            item.duration,
        );

        return () => window.clearTimeout(timer);
    }, [item.id, item.duration]);

    const icon =
        item.kind === 'success'
            ? 'check'
            : item.kind === 'error'
              ? 'alert'
              : 'info';

    return (
        <div
            className={`toast toast-${item.kind}`}
            role={item.kind === 'error' ? 'alert' : 'status'}
        >
            <span className="toast-icon-wrap">
                <Icon name={icon} size={18} />
            </span>
            <div className="toast-body">
                {item.title ? <strong>{item.title}</strong> : null}
                <p>{item.message}</p>
            </div>
            {item.action ? (
                <button
                    type="button"
                    className="toast-action"
                    onClick={() => {
                        item.action?.onClick();
                        dismissToast(item.id);
                    }}
                >
                    {item.action.label}
                </button>
            ) : null}
            <button
                type="button"
                className="toast-close"
                onClick={() => dismissToast(item.id)}
                aria-label="Cerrar aviso"
            >
                <Icon name="close" size={16} />
            </button>
        </div>
    );
}
