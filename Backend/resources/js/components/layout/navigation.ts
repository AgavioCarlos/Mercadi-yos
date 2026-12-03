import type { IconName } from '../ui/Icon';

export type NavItem = {
    href: string;
    label: string;
    /** Texto corto para la barra inferior. */
    short?: string;
    icon: IconName;
    /** Rutas adicionales que también marcan el elemento como activo. */
    match?: string[];
    exact?: boolean;
    /** Módulo que debe estar activo para mostrar el elemento. */
    requires?: 'pedidos';
};

export type ShellVariant = 'public' | 'provider' | 'focus';

export const publicNav: NavItem[] = [
    { href: '/', label: 'Inicio', icon: 'home', exact: true, match: ['/home'] },
    { href: '/hoy', label: 'Hoy en el pueblo', short: 'Hoy', icon: 'calendar' },
    {
        href: '/visita',
        label: 'Explora y visita',
        short: 'Visita',
        icon: 'compass',
    },
    { href: '/cultura', label: 'Cultura', icon: 'book' },
    { href: '/tablon', label: 'Tablón', icon: 'megaphone' },
];

export const providerNav: NavItem[] = [
    { href: '/dashboard', label: 'Panel', icon: 'grid', exact: true },
    { href: '/dashboard/pedidos', label: 'Pedidos', icon: 'bag', requires: 'pedidos' },
    { href: '/dashboard/productos', label: 'Productos', icon: 'box' },
    {
        href: '/dashboard/sucursales',
        label: 'Mi negocio',
        short: 'Negocio',
        icon: 'store',
    },
];

export function visibleItems(items: NavItem[], features: { pedidos: boolean }): NavItem[] {
    return items.filter((item) => !item.requires || features[item.requires]);
}

function pathOf(url: string): string {
    const path = url.split(/[?#]/)[0] || '/';

    return path.length > 1 ? path.replace(/\/$/, '') : path;
}

export function isActive(item: NavItem, url: string): boolean {
    const path = pathOf(url);
    const targets = [item.href, ...(item.match ?? [])].map(pathOf);

    return targets.some((target) =>
        item.exact || target === '/'
            ? path === target
            : path === target || path.startsWith(`${target}/`),
    );
}
