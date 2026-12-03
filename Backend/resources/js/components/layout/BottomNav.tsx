import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { useFeatures } from '../../lib/features';
import Icon from '../ui/Icon';
import MoreSheet from './MoreSheet';
import { isActive, providerNav, publicNav, visibleItems } from './navigation';
import type { NavItem } from './navigation';
import useShellUser from './useShellUser';

type Props = {
    variant: 'public' | 'provider';
};

/**
 * Barra de navegación inferior (solo móvil): cuatro destinos principales y
 * «Más». En la variante pública el Tablón pasa al menú «Más» para dejar
 * espacio táctil suficiente (≥ 64px por pestaña en 360px).
 */
export default function BottomNav({ variant }: Props) {
    const { url } = useShellUser();
    const [moreOpen, setMoreOpen] = useState(false);
    const features = useFeatures();
    const items: NavItem[] =
        variant === 'provider'
            ? visibleItems(providerNav, features)
            : publicNav.slice(0, 4);

    return (
        <>
            <nav className="bottom-nav" aria-label="Navegación principal">
                {items.map((item) => {
                    const active = isActive(item, url);

                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`bottom-nav-item ${active ? 'is-active' : ''}`}
                            aria-current={active ? 'page' : undefined}
                        >
                            <Icon name={item.icon} size={22} />
                            <span>{item.short ?? item.label}</span>
                        </Link>
                    );
                })}
                <button
                    type="button"
                    className={`bottom-nav-item ${moreOpen ? 'is-active' : ''}`}
                    onClick={() => setMoreOpen(true)}
                    aria-haspopup="dialog"
                    aria-expanded={moreOpen}
                >
                    <Icon name="menu" size={22} />
                    <span>Más</span>
                </button>
            </nav>
            <MoreSheet
                open={moreOpen}
                onClose={() => setMoreOpen(false)}
                variant={variant}
            />
        </>
    );
}
