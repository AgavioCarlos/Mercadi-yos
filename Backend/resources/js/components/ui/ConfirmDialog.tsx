import type { ReactNode } from 'react';
import Sheet from './Sheet';

type Props = {
    open: boolean;
    title: string;
    children?: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    tone?: 'danger' | 'default';
    processing?: boolean;
    onConfirm: () => void;
    onCancel: () => void;
};

/** Confirmación con el estilo de la app (sustituye a `window.confirm`). */
export default function ConfirmDialog({
    open,
    title,
    children,
    confirmLabel = 'Confirmar',
    cancelLabel = 'Cancelar',
    tone = 'default',
    processing = false,
    onConfirm,
    onCancel,
}: Props) {
    return (
        <Sheet
            open={open}
            onClose={onCancel}
            title={title}
            size="sm"
            footer={
                <>
                    <button
                        type="button"
                        className="button button-ghost"
                        onClick={onCancel}
                        data-autofocus
                    >
                        {cancelLabel}
                    </button>
                    <button
                        type="button"
                        className={`button ${tone === 'danger' ? 'button-danger' : 'button-coral'}`}
                        onClick={onConfirm}
                        disabled={processing}
                    >
                        {processing ? 'Procesando…' : confirmLabel}
                    </button>
                </>
            }
        >
            {children ? <div className="confirm-text">{children}</div> : null}
        </Sheet>
    );
}
