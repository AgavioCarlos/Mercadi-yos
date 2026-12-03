type Props = {
    lines?: number;
    className?: string;
};

/** Bloques de carga con animación suave (respeta movimiento reducido). */
export default function Skeleton({ lines = 3, className = '' }: Props) {
    return (
        <div
            className={`skeleton-group ${className}`.trim()}
            role="status"
            aria-live="polite"
        >
            <span className="visually-hidden">Cargando…</span>
            {Array.from({ length: lines }, (_, index) => (
                <span
                    key={index}
                    className="skeleton"
                    style={{ width: `${index === lines - 1 ? 60 : 100}%` }}
                    aria-hidden="true"
                />
            ))}
        </div>
    );
}
