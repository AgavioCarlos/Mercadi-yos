/**
 * Almacén mínimo de notificaciones (toasts). Cualquier módulo puede llamar a
 * `toast.success()` / `toast.error()`; el componente <Toaster /> se suscribe
 * y las muestra. Los mensajes flash del backend (`success` / `error`) se
 * convierten en toasts automáticamente desde <Toaster />.
 */
export type ToastKind = 'success' | 'error' | 'info';

export type ToastAction = { label: string; onClick: () => void };

export type ToastItem = {
    id: number;
    kind: ToastKind;
    message: string;
    title?: string;
    action?: ToastAction;
    /** Milisegundos antes de ocultarse; `null` = hasta que se cierre. */
    duration: number | null;
};

type Options = Partial<Pick<ToastItem, 'title' | 'action' | 'duration'>>;
type Listener = (items: ToastItem[]) => void;

let items: ToastItem[] = [];
let nextId = 1;
const listeners = new Set<Listener>();
const recent = new Map<string, number>();

function emit() {
    listeners.forEach((listener) => listener(items));
}

function push(kind: ToastKind, message: string, options: Options = {}) {
    const text = message.trim();

    if (!text) {
        return -1;
    }

    // Evita duplicados cuando el mismo mensaje llega dos veces seguidas
    // (por ejemplo, el flash inicial y el evento de navegación).
    const key = `${kind}:${text}`;
    const now = Date.now();
    const last = recent.get(key);

    if (last && now - last < 1500) {
        return -1;
    }

    recent.set(key, now);

    const id = nextId++;
    const duration =
        options.duration !== undefined
            ? options.duration
            : kind === 'error'
              ? null
              : 4500;

    items = [...items, { id, kind, message: text, ...options, duration }].slice(
        -4,
    );
    emit();

    return id;
}

export function dismissToast(id: number) {
    items = items.filter((item) => item.id !== id);
    emit();
}

export function subscribeToasts(listener: Listener) {
    listeners.add(listener);
    listener(items);

    return () => {
        listeners.delete(listener);
    };
}

export const toast = {
    success: (message: string, options?: Options) =>
        push('success', message, options),
    error: (message: string, options?: Options) =>
        push('error', message, options),
    info: (message: string, options?: Options) =>
        push('info', message, options),
};
