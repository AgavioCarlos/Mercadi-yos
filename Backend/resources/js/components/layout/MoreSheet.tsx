import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { useFeatures } from '../../lib/features';
import {
    canPromptInstall,
    clearOfflinePages,
    isIos,
    isStandalone,
    promptInstall,
    subscribeInstall,
} from '../../lib/pwa';
import Icon from '../ui/Icon';
import type { IconName } from '../ui/Icon';
import Sheet from '../ui/Sheet';
import type { ShellVariant } from './navigation';
import useShellUser from './useShellUser';

type Props = {
    open: boolean;
    onClose: () => void;
    variant: ShellVariant;
};

/** Menú «Más» de la barra inferior: secciones secundarias, cuenta e instalación. */
export default function MoreSheet({ open, onClose, variant }: Props) {
    const { isAuthenticated, firstName } = useShellUser();
    const features = useFeatures();
    const [installable, setInstallable] = useState(canPromptInstall);
    const [showIosHint, setShowIosHint] = useState(false);

    useEffect(
        () => subscribeInstall(() => setInstallable(canPromptInstall())),
        [],
    );

    const iosInstall = !installable && isIos() && !isStandalone();

    return (
        <Sheet
            open={open}
            onClose={onClose}
            eyebrow={firstName ? `Hola, ${firstName}` : 'Mercadi-yos'}
            title="Más opciones"
        >
            <nav aria-label="Más opciones" className="more-menu">
                {variant === 'provider' ? (
                    <MenuGroup title="Tu cuenta">
                        <MenuLink href="/perfil" icon="user" onClick={onClose}>
                            Mi perfil
                        </MenuLink>
                        <MenuLink href="/" icon="home" onClick={onClose}>
                            Ver la guía pública
                        </MenuLink>
                    </MenuGroup>
                ) : (
                    <>
                        <MenuGroup title="Explorar">
                            <MenuLink
                                href="/#negocios"
                                icon="store"
                                onClick={onClose}
                            >
                                Negocios y oficios
                            </MenuLink>
                            <MenuLink
                                href="/tablon"
                                icon="megaphone"
                                onClick={onClose}
                            >
                                Tablón comunitario
                            </MenuLink>
                        </MenuGroup>
                        <MenuGroup title="Tu cuenta">
                            {isAuthenticated ? (
                                <>
                                    {features.pedidos ? (
                                        <MenuLink
                                            href="/pedidos"
                                            icon="bag"
                                            onClick={onClose}
                                        >
                                            Mis pedidos
                                        </MenuLink>
                                    ) : null}
                                    <MenuLink
                                        href="/perfil"
                                        icon="user"
                                        onClick={onClose}
                                    >
                                        Mi perfil
                                    </MenuLink>
                                </>
                            ) : (
                                <>
                                    <MenuLink
                                        href="/login"
                                        icon="login"
                                        onClick={onClose}
                                    >
                                        Iniciar sesión
                                    </MenuLink>
                                    <MenuLink
                                        href="/registro"
                                        icon="user"
                                        onClick={onClose}
                                    >
                                        Crear una cuenta
                                    </MenuLink>
                                    <MenuLink
                                        href="/registro/proveedor"
                                        icon="store"
                                        onClick={onClose}
                                    >
                                        Registrar mi negocio
                                    </MenuLink>
                                </>
                            )}
                        </MenuGroup>
                    </>
                )}

                {installable || iosInstall ? (
                    <MenuGroup title="App">
                        <button
                            type="button"
                            className="more-menu-item"
                            onClick={() => {
                                if (installable) {
                                    void promptInstall();
                                    onClose();
                                } else {
                                    setShowIosHint((value) => !value);
                                }
                            }}
                            aria-expanded={iosInstall ? showIosHint : undefined}
                        >
                            <Icon name="download" />
                            <span>Instalar Mercadi-yos</span>
                        </button>
                        {iosInstall && showIosHint ? (
                            <p className="more-menu-hint">
                                En Safari toca <strong>Compartir</strong> y
                                luego <strong>Agregar a inicio</strong>.
                            </p>
                        ) : null}
                    </MenuGroup>
                ) : null}

                {isAuthenticated ? (
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="more-menu-item more-menu-danger"
                        onClick={() => {
                            clearOfflinePages();
                            onClose();
                        }}
                    >
                        <Icon name="logout" />
                        <span>Cerrar sesión</span>
                    </Link>
                ) : null}
            </nav>
        </Sheet>
    );
}

function MenuGroup({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="more-menu-group">
            <p className="more-menu-title">{title}</p>
            {children}
        </div>
    );
}

function MenuLink({
    href,
    icon,
    children,
    onClick,
}: {
    href: string;
    icon: IconName;
    children: ReactNode;
    onClick: () => void;
}) {
    return (
        <Link href={href} className="more-menu-item" onClick={onClick}>
            <Icon name={icon} />
            <span>{children}</span>
            <Icon name="chevron" size={18} className="more-menu-chevron" />
        </Link>
    );
}
