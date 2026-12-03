import { Head, Link } from '@inertiajs/react';
import { lazy, Suspense, useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import HeroClockLogo from '../components/HeroClockLogo';
import { WhatsappIcon } from '../components/Icons';
import AppLayout from '../components/layout/AppLayout';
import Icon from '../components/ui/Icon';
import { trackInteraction } from '../lib/interactions';
import { phoneUrl } from '../lib/maps';
import { scheduleStatus } from '../lib/schedule';
import type { Notice, WeekSchedule } from '../lib/schedule';
import { fold, money } from '../lib/text';
import { whatsappUrl } from '../lib/whatsapp';
import type { GuideEntry } from '../types/guide';

type Business = {
    id: number;
    nombre: string;
    descripcion: string | null;
    logo_url: string | null;
    slug: string;
    tipo: string;
    id_tipo_negocio?: number;
    id_sucursal?: number | null;
    sucursal: string | null;
    direccion: string | null;
    codigo_postal: string | null;
    telefono: string | null;
    horario: string | { texto?: string } | null;
    horario_dias?: WeekSchedule | null;
    aviso?: Notice;
    latitud: number | null;
    longitud: number | null;
};

type ProductMatch = {
    id: number;
    nombre: string;
    negocio_id: number;
    negocio: string;
    slug: string;
    logo_url: string | null;
    precio: number | null;
    agotado: boolean;
};

type BusinessType = {
    id: number;
    nombre: string;
};

type Props = {
    businesses: Business[];
    businessTypes: BusinessType[];
    todayEntries: GuideEntry[];
    boardEntries: GuideEntry[];
    userName?: string | null;
};

const palette = ['coral', 'sage', 'gold', 'ink'];

// El mapa (Leaflet) solo se descarga cuando alguien abre una ubicación.
const BranchLocationModal = lazy(
    () => import('../components/BranchLocationModal'),
);

export default function Home({ businesses, businessTypes }: Props) {
    const [selectedTypeId, setSelectedTypeId] = useState<number | null>(null);
    const [searchQuery, setSearchQuery] = useState('');
    const [openNow, setOpenNow] = useState(false);
    const [productMatches, setProductMatches] = useState<ProductMatch[]>([]);
    const [now, setNow] = useState(() => new Date());

    useEffect(() => {
        const timer = window.setInterval(() => setNow(new Date()), 60_000);

        return () => window.clearInterval(timer);
    }, []);

    // "¿Quién vende…?": busca también en los productos publicados.
    useEffect(() => {
        const query = searchQuery.trim();

        if (query.length < 2) {
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            fetch(`/buscar?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) => (response.ok ? response.json() : { productos: [] }))
                .then((data: { productos?: ProductMatch[] }) => setProductMatches(data.productos ?? []))
                .catch(() => undefined);
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [searchQuery]);

    const visibleMatches = useMemo(
        () => (searchQuery.trim().length >= 2 ? productMatches : []),
        [searchQuery, productMatches],
    );

    const statusById = useMemo(() => {
        const map = new Map<string, ReturnType<typeof scheduleStatus>>();

        businesses.forEach((business) => {
            map.set(`${business.id}-${business.id_sucursal ?? 0}`, scheduleStatus(business.horario_dias, business.aviso ?? null, now));
        });

        return map;
    }, [businesses, now]);
    const [brokenImages, setBrokenImages] = useState<Record<number, boolean>>(
        {},
    );
    const [activeLocation, setActiveLocation] = useState<
        (Omit<Business, 'horario'> & { horario: string | null }) | null
    >(null);

    const filteredBusinesses = useMemo(() => {
        return businesses.filter((business) => {
            const matchesType =
                selectedTypeId === null ||
                business.id_tipo_negocio === selectedTypeId ||
                business.tipo ===
                    businessTypes.find((t) => t.id === selectedTypeId)?.nombre;

            const state = statusById.get(`${business.id}-${business.id_sucursal ?? 0}`)?.state;
            const matchesOpen = !openNow || state === 'open' || state === 'closing';
            const query = fold(searchQuery.trim());

            if (!query) {
                return matchesType && matchesOpen;
            }

            const matchesQuery =
                [business.nombre, business.descripcion, business.sucursal, business.tipo, business.direccion]
                    .some((value) => fold(value).includes(query)) ||
                visibleMatches.some((product) => product.negocio_id === business.id);

            return matchesType && matchesOpen && matchesQuery;
        });
    }, [businesses, businessTypes, selectedTypeId, searchQuery, openNow, statusById, visibleMatches]);

    const hasActiveFilters =
        selectedTypeId !== null || searchQuery.trim() !== '' || openNow;

    const submitHeroSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        document
            .getElementById('negocios')
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    return (
        <>
            <Head title="Mercadiyos" />
            <AppLayout className="market-shell home-page">

                <main>
                    <section className="hero-band">
                        <div className="hero-copy">
                            <p className="eyebrow">La guía de tu pueblo</p>
                            <h1>
                                Hoy en el pueblo, <em>más cerca.</em>
                            </h1>
                            <p className="hero-text">
                                Encuentra qué hacer, dónde ir y a quién
                                contactar. Explora los negocios, lugares y
                                cultura de la comunidad.
                            </p>
                            {/* <form
                                className="hero-search"
                                role="search"
                                onSubmit={submitHeroSearch}
                            >
                                <label
                                    htmlFor="hero-search-input"
                                    className="visually-hidden"
                                >
                                    Buscar negocios y oficios
                                </label>
                                <Icon name="search" size={20} />
                                <input
                                    id="hero-search-input"
                                    type="search"
                                    enterKeyHint="search"
                                    placeholder="¿Qué buscas? Ej. tamales, pan, plomero"
                                    value={searchQuery}
                                    onChange={(event) =>
                                        setSearchQuery(event.target.value)
                                    }
                                />
                                <button
                                    type="submit"
                                    className="button button-coral"
                                >
                                    Buscar
                                </button>
                            </form> */}
                        </div>
                        <div className="hero-art">
                            <HeroClockLogo />
                        </div>
                    </section>
                    <section id="negocios" className="directory-section">
                                                    <form
                                className="hero-search"
                                role="search"
                                onSubmit={submitHeroSearch}
                            >
                                <label
                                    htmlFor="hero-search-input"
                                    className="visually-hidden"
                                >
                                    Buscar negocios y oficios
                                </label>
                                <Icon name="search" size={20} />
                                <input
                                    id="hero-search-input"
                                    type="search"
                                    enterKeyHint="search"
                                    placeholder="¿Qué buscas? Ej. tamales, pan, plomero"
                                    value={searchQuery}
                                    onChange={(event) =>
                                        setSearchQuery(event.target.value)
                                    }
                                />
                                <button
                                    type="submit"
                                    className="button button-coral"
                                >
                                    Buscar
                                </button>
                            </form>
                        <div className="directory-filters">
                            <div
                                className="filter-row"
                                aria-label="Tipos de negocio"
                            >
                                <button
                                    type="button"
                                    aria-pressed={openNow}
                                    className={`filter-chip filter-chip--open ${openNow ? 'active' : ''}`}
                                    onClick={() => setOpenNow((prev) => !prev)}
                                >
                                    <i aria-hidden="true" /> Abierto ahora
                                </button>
                                <button
                                    type="button"
                                    aria-pressed={selectedTypeId === null}
                                    className={`filter-chip ${selectedTypeId === null ? 'active' : ''}`}
                                    onClick={() => setSelectedTypeId(null)}
                                >
                                    Todos
                                </button>
                                {businessTypes.map((type) => (
                                    <button
                                        key={type.id}
                                        type="button"
                                        aria-pressed={selectedTypeId === type.id}
                                        className={`filter-chip ${selectedTypeId === type.id ? 'active' : ''}`}
                                        onClick={() =>
                                            setSelectedTypeId((prev) =>
                                                prev === type.id
                                                    ? null
                                                    : type.id,
                                            )
                                        }
                                    >
                                        {type.nombre}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {visibleMatches.length > 0 ? (
                            <section className="product-matches" aria-label="Productos que coinciden">
                                <h2>¿Quién vende «{searchQuery.trim()}»?</h2>
                                <ul>
                                    {visibleMatches.map((product) => (
                                        <li key={`${product.negocio_id}-${product.id}`}>
                                            <Link href={`/negocios/${product.slug}`} className="product-match">
                                                <span className="product-match-name">{product.nombre}</span>
                                                <span className="product-match-business">{product.negocio}</span>
                                                <span className="product-match-price">
                                                    {product.agotado ? 'Agotado hoy' : product.precio !== null ? money(product.precio) : ''}
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ) : null}

                        {filteredBusinesses.length > 0 ? (
                            <div className="business-grid">
                                {filteredBusinesses.map((business, index) => {
                                    const cardKey = business.id_sucursal
                                        ? `${business.id}-${business.id_sucursal}`
                                        : `${business.id}-${index}`;
                                    const showImage = Boolean(
                                        business.logo_url &&
                                            !brokenImages[business.id],
                                    );
                                    const addressLabel =
                                        business.direccion ||
                                        business.sucursal ||
                                        'Ubicación por confirmar';
                                    const callHref = phoneUrl(
                                        business.telefono,
                                    );
                                    const status = statusById.get(
                                        `${business.id}-${business.id_sucursal ?? 0}`,
                                    );

                                    return (
                                        <article
                                            key={cardKey}
                                            className={`business-card ${palette[index % palette.length]}`}
                                        >
                                            <Link
                                                href={`/negocios/${business.slug}`}
                                                className={`business-image ${showImage ? 'has-image' : ''}`}
                                            >
                                                {showImage ? (
                                                    <img
                                                        src={
                                                            business.logo_url as string
                                                        }
                                                        alt={`Imagen de ${business.nombre}`}
                                                        loading="lazy"
                                                        decoding="async"
                                                        onError={() =>
                                                            setBrokenImages(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    [business.id]:
                                                                        true,
                                                                }),
                                                            )
                                                        }
                                                    />
                                                ) : (
                                                    <span>
                                                        {business.nombre
                                                            .slice(0, 1)
                                                            .toUpperCase()}
                                                    </span>
                                                )}
                                            </Link>
                                            <div className="business-details">
                                                <div className="card-kicker">
                                                    <span>{business.tipo}</span>
                                                    <span>·</span>
                                                    <span>
                                                        {business.codigo_postal ||
                                                            'Zona local'}
                                                    </span>
                                                </div>
                                                <Link
                                                    href={`/negocios/${business.slug}`}
                                                    className="business-title-link"
                                                    title={business.nombre}
                                                >
                                                    <h3>{business.nombre}</h3>
                                                </Link>
                                                {status ? (
                                                    <p
                                                        className={`open-status open-status--${status.state}`}
                                                    >
                                                        <i aria-hidden="true" />{' '}
                                                        {status.label}
                                                    </p>
                                                ) : null}
                                                {business.aviso ? (
                                                    <p
                                                        className={`card-notice ${business.aviso.tipo === 'C' ? 'is-closed' : ''}`}
                                                    >
                                                        <Icon
                                                            name="megaphone"
                                                            size={15}
                                                        />{' '}
                                                        {business.aviso.texto}
                                                    </p>
                                                ) : null}
                                                <button
                                                    type="button"
                                                    className="business-location-button"
                                                    title={addressLabel}
                                                    onClick={() =>
                                                        setActiveLocation({
                                                            ...business,
                                                            horario: null,
                                                        })
                                                    }
                                                >
                                                    <span className="business-location-label">
                                                        <Icon
                                                            name="pin"
                                                            size={18}
                                                        />
                                                        <span className="business-location-text">
                                                            {addressLabel}
                                                        </span>
                                                    </span>
                                                    <Icon
                                                        name="chevron"
                                                        size={18}
                                                    />
                                                </button>
                                                {business.telefono ||
                                                callHref ? (
                                                    <div className="business-card-actions">
                                                        {business.telefono ? (
                                                            <a
                                                                href={whatsappUrl(
                                                                    business.telefono,
                                                                    `Hola, vi ${business.nombre} en la guía de Mercadi-yos y quisiera más información.`,
                                                                )}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                className="whatsapp-button business-whatsapp-button"
                                                                onClick={() =>
                                                                    trackInteraction(
                                                                        business.slug,
                                                                        'whatsapp',
                                                                    )
                                                                }
                                                            >
                                                                <WhatsappIcon />
                                                                <span>
                                                                    WhatsApp
                                                                </span>
                                                            </a>
                                                        ) : null}
                                                        {callHref ? (
                                                            <a
                                                                href={callHref}
                                                                className="button button-ghost business-call-button"
                                                                onClick={() =>
                                                                    trackInteraction(
                                                                        business.slug,
                                                                        'llamada',
                                                                    )
                                                                }
                                                            >
                                                                <Icon
                                                                    name="phone"
                                                                    size={17}
                                                                />
                                                                <span>
                                                                    Llamar
                                                                </span>
                                                            </a>
                                                        ) : null}
                                                    </div>
                                                ) : null}
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        ) : hasActiveFilters ? (
                            <div className="empty-state">
                                <span className="empty-mark">
                                    <Icon name="search" size={40} />
                                </span>
                                <h3>No se encontraron negocios</h3>
                                <p>
                                    No hay negocios que coincidan con los
                                    filtros aplicados.
                                </p>
                                <button
                                    type="button"
                                    className="button button-dark"
                                    onClick={() => {
                                        setSelectedTypeId(null);
                                        setSearchQuery('');
                                        setOpenNow(false);
                                    }}
                                >
                                    Restablecer filtros
                                </button>
                            </div>
                        ) : (
                            <div className="empty-state">
                                <span className="empty-mark">+</span>
                                <h3>Tu zona está por estrenarse</h3>
                                <p>
                                    Aún no hay negocios publicados. Sé quien
                                    abra la puerta.
                                </p>
                                <Link
                                    href="/registro/proveedor"
                                    className="button button-dark"
                                >
                                    Registrar el primer negocio
                                </Link>
                            </div>
                        )}
                    </section>
                </main>
                <footer className="footer">
                    <span>Mercadi-yos</span>
                    <span>Comercio con rostro y raíces.</span>
                </footer>
            </AppLayout>
            {activeLocation ? (
                <Suspense fallback={null}>
                    <BranchLocationModal
                        target={activeLocation}
                        onClose={() => setActiveLocation(null)}
                    />
                </Suspense>
            ) : null}
        </>
    );
}
