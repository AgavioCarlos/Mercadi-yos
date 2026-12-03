import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useFeatures } from '../../lib/features';
import { clearOfflinePages } from '../../lib/pwa';
import Icon from '../ui/Icon';
import { isActive, providerNav, publicNav, visibleItems } from './navigation';
import type { ShellVariant } from './navigation';
import useShellUser from './useShellUser';

type Props = {
    variant: ShellVariant;
    /** Título que se muestra en móvil junto al botón «atrás». */
    title?: string;
    backHref?: string;
    backLabel?: string;
    /** Contenido a la derecha (solo variante «focus»: paso del registro, etc.). */
    aside?: ReactNode;
};

/**
 * Cabecera fija de la app.
 * - Escritorio: marca + navegación horizontal + cuenta.
 * - Móvil: botón «atrás» o marca, título y acceso a la cuenta; la navegación
 *   principal vive en la barra inferior (<BottomNav />).
 */
export default function AppHeader({
    variant,
    title,
    backHref,
    backLabel = 'Volver',
    aside,
}: Props) {
    const { url, isAuthenticated, firstName } = useShellUser();
    const features = useFeatures();
    const homeHref = variant === 'provider' ? '/dashboard' : '/';
    const items =
        variant === 'provider'
            ? visibleItems(providerNav, features)
            : variant === 'public'
              ? publicNav
              : [];
    const showMobileTitle = Boolean(backHref && title);

    return (
        <header className={`app-header app-header--${variant}`}>
            <div className="app-header-inner">
                <div className="app-header-start">
                    {backHref ? (
                        <Link
                            href={backHref}
                            className="icon-button app-header-back"
                            aria-label={backLabel}
                        >
                            <Icon name="back" />
                        </Link>
                    ) : null}
                    <Link
                        href={homeHref}
                        className={`brand ${showMobileTitle ? 'brand--hide-mobile' : ''}`}
                        aria-label="Mercadiyos, inicio"
                    >
                        <img
                            src="/logo.png"
                            alt=""
                            className="brand-mark"
                            width={32}
                            height={32}
                        />
                        <span>Mercadiyos</span>
                    </Link>
                    {showMobileTitle ? (
                        <span className="app-header-title">{title}</span>
                    ) : null}
                    {backHref ? (
                        <Link href={backHref} className="app-header-backlink">
                            ← {backLabel}
                        </Link>
                    ) : null}
                </div>

                {items.length > 0 ? (
                    <nav
                        className="app-header-nav"
                        aria-label="Navegación principal"
                    >
                        {items.map((item) => {
                            const active = isActive(item, url);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className={active ? 'is-active' : ''}
                                    aria-current={active ? 'page' : undefined}
                                >
                                    {item.label}
                                </Link>
                            );
                        })}
                    </nav>
                ) : null}

                <div className="app-header-end">
                    {variant === 'focus' ? (
                        aside
                    ) : isAuthenticated ? (
                        <>
                            {variant === 'public' && features.pedidos ? (
                                <Link
                                    href="/pedidos"
                                    className="app-header-link hide-mobile"
                                >
                                    Mis pedidos
                                </Link>
                            ) : null}
                            <Link
                                href="/perfil"
                                className="app-header-account"
                                aria-label="Mi perfil"
                            >
                                <span className="avatar" aria-hidden="true">
                                    {(firstName ?? '?').charAt(0).toUpperCase()}
                                </span>
                                <span className="hide-mobile">
                                    {firstName ?? 'Mi perfil'}
                                </span>
                            </Link>
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                className="app-header-link app-header-logout hide-mobile"
                                onClick={clearOfflinePages}
                            >
                                Salir
                            </Link>
                        </>
                    ) : (
                        <>
                            <Link href="/login" className="app-header-link">
                                Entrar
                            </Link>
                            <Link
                                href="/registro/proveedor"
                                className="button button-dark button-sm hide-mobile"
                            >
                                Registrar mi negocio
                            </Link>
                        </>
                    )}
                </div>
            </div>
        </header>
    );
}
