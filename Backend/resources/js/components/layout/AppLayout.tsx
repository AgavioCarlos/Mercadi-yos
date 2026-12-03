import type { ReactNode } from 'react';
import AppHeader from './AppHeader';
import BottomNav from './BottomNav';
import type { ShellVariant } from './navigation';

type Props = {
    /**
     * public   → guía y catálogo (barra inferior pública)
     * provider → panel de proveedor (barra inferior del panel)
     * focus    → inicio de sesión y registros (sin navegación que distraiga)
     */
    variant?: ShellVariant;
    /** Clases del contenedor de la página (p. ej. "market-shell home-page"). */
    className?: string;
    title?: string;
    backHref?: string;
    backLabel?: string;
    headerAside?: ReactNode;
    children: ReactNode;
};

/** Estructura común de todas las pantallas: cabecera, contenido y navegación. */
export default function AppLayout({
    variant = 'public',
    className = '',
    title,
    backHref,
    backLabel,
    headerAside,
    children,
}: Props) {
    return (
        <div className={`app-shell app-shell--${variant} ${className}`.trim()}>
            <a href="#contenido" className="skip-link">
                Saltar al contenido
            </a>
            <AppHeader
                variant={variant}
                title={title}
                backHref={backHref}
                backLabel={backLabel}
                aside={headerAside}
            />
            <div id="contenido" className="app-content" tabIndex={-1}>
                {children}
            </div>
            {variant !== 'focus' ? <BottomNav variant={variant} /> : null}
        </div>
    );
}
