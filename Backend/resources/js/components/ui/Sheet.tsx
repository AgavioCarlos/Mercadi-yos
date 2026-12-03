import { useEffect, useId, useRef } from 'react';
import type { PointerEvent as ReactPointerEvent, ReactNode } from 'react';
import { createPortal } from 'react-dom';
import Icon from './Icon';

type Props = {
    open: boolean;
    onClose: () => void;
    title: ReactNode;
    eyebrow?: ReactNode;
    children: ReactNode;
    /** Acciones fijas al pie (botones principales). */
    footer?: ReactNode;
    /** Si es false no se cierra con Esc, fondo ni gesto (p. ej. pedido entrante). */
    dismissible?: boolean;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
};

const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

let openSheets = 0;

/**
 * Diálogo accesible que en móvil se presenta como hoja inferior (bottom
 * sheet, con gesto de deslizar hacia abajo para cerrar) y en escritorio como
 * ventana centrada. Gestiona foco, tecla Esc y bloqueo de scroll.
 */
export default function Sheet({
    open,
    onClose,
    title,
    eyebrow,
    children,
    footer,
    dismissible = true,
    size = 'md',
    className = '',
}: Props) {
    const titleId = useId();
    const panelRef = useRef<HTMLDivElement>(null);
    const dragStart = useRef<number | null>(null);
    const dragOffset = useRef(0);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const previouslyFocused = document.activeElement as HTMLElement | null;
        const panel = panelRef.current;

        openSheets += 1;
        document.documentElement.classList.add('has-sheet');

        const first = panel?.querySelector<HTMLElement>(
            '[data-autofocus], ' + FOCUSABLE,
        );
        (first && first.dataset.autofocus !== undefined ? first : panel)?.focus({
            preventScroll: true,
        });

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && dismissible) {
                event.stopPropagation();
                onCloseRef.current();

                return;
            }

            if (event.key !== 'Tab' || !panel) {
                return;
            }

            const focusable = Array.from(
                panel.querySelectorAll<HTMLElement>(FOCUSABLE),
            ).filter((element) => element.offsetParent !== null);

            if (focusable.length === 0) {
                event.preventDefault();

                return;
            }

            const firstEl = focusable[0];
            const lastEl = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === firstEl) {
                event.preventDefault();
                lastEl.focus();
            } else if (!event.shiftKey && document.activeElement === lastEl) {
                event.preventDefault();
                firstEl.focus();
            }
        };

        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('keydown', onKeyDown);
            openSheets = Math.max(0, openSheets - 1);

            if (openSheets === 0) {
                document.documentElement.classList.remove('has-sheet');
            }

            previouslyFocused?.focus?.({ preventScroll: true });
        };
    }, [open, dismissible]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    const onPointerDown = (event: ReactPointerEvent<HTMLDivElement>) => {
        if (
            !dismissible ||
            event.pointerType === 'mouse' ||
            (event.target as HTMLElement).closest('button')
        ) {
            return;
        }

        dragStart.current = event.clientY;
        dragOffset.current = 0;
        event.currentTarget.setPointerCapture(event.pointerId);
    };

    const onPointerMove = (event: ReactPointerEvent<HTMLDivElement>) => {
        if (dragStart.current === null || !panelRef.current) {
            return;
        }

        dragOffset.current = Math.max(0, event.clientY - dragStart.current);
        panelRef.current.style.transform = `translateY(${dragOffset.current}px)`;
    };

    const onPointerUp = () => {
        if (dragStart.current === null || !panelRef.current) {
            return;
        }

        const shouldClose = dragOffset.current > 90;
        dragStart.current = null;
        panelRef.current.style.transform = '';

        if (shouldClose) {
            onCloseRef.current();
        }
    };

    return createPortal(
        <div
            className="sheet-overlay"
            onClick={dismissible ? () => onCloseRef.current() : undefined}
        >
            <div
                ref={panelRef}
                className={`sheet sheet-${size} ${className}`.trim()}
                role="dialog"
                aria-modal="true"
                aria-labelledby={titleId}
                tabIndex={-1}
                onClick={(event) => event.stopPropagation()}
            >
                <div
                    className="sheet-header"
                    onPointerDown={onPointerDown}
                    onPointerMove={onPointerMove}
                    onPointerUp={onPointerUp}
                    onPointerCancel={onPointerUp}
                >
                    {dismissible ? (
                        <span className="sheet-handle" aria-hidden="true" />
                    ) : null}
                    <div className="sheet-heading">
                        {eyebrow ? <p className="eyebrow">{eyebrow}</p> : null}
                        <h2 id={titleId}>{title}</h2>
                    </div>
                    {dismissible ? (
                        <button
                            type="button"
                            className="icon-button sheet-close"
                            onClick={() => onCloseRef.current()}
                            aria-label="Cerrar"
                        >
                            <Icon name="close" />
                        </button>
                    ) : null}
                </div>
                <div className="sheet-body">{children}</div>
                {footer ? <div className="sheet-footer">{footer}</div> : null}
            </div>
        </div>,
        document.body,
    );
}
