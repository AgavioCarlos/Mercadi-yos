import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { WhatsappIcon } from '@/components/Icons';
import { whatsappUrl } from '@/lib/whatsapp';
import AppLayout from '../../components/layout/AppLayout';
import OrderSummary from '../../components/OrderSummary';
import Icon from '../../components/ui/Icon';
import Sheet from '../../components/ui/Sheet';
import { trackInteraction } from '../../lib/interactions';
import { directionsUrl, phoneUrl } from '../../lib/maps';
import { scheduleStatus } from '../../lib/schedule';
import type { Notice, WeekSchedule } from '../../lib/schedule';
import { money } from '../../lib/text';
import { toast } from '../../lib/toast';

type Business = {
    id: number;
    nombre: string;
    descripcion: string | null;
    logo_url: string | null;
    menu_imagen_url: string | null;
    slug: string;
    tipo: string;
};

type Branch = {
    id: number;
    nombre: string;
    direccion: string;
    horario?: string | null;
    horario_dias?: WeekSchedule | null;
    codigo_postal: string | null;
    telefono: string | null;
    latitud: number | null;
    longitud: number | null;
    entrega_domicilio: boolean;
    costo_envio: number;
    pedido_minimo: number;
    zonas: string[];
};

type Product = {
    branch_id: number;
    id: number;
    nombre: string;
    descripcion: string | null;
    precio: string;
    categoria: string;
    imagen: string | null;
    agotado: boolean;
};

type Review = {
    id: number;
    calificacion: number;
    comentario: string | null;
    fecha: string;
    usuario: string;
};

type Props = {
    business: Business;
    branches: Branch[];
    products: Product[];
    reviews?: Review[];
    paymentMethods: string[];
    notice: Notice;
    ordersEnabled: boolean;
    canOrder: boolean;
    canReview: boolean;
    success?: string;
};

type Cart = Record<number, number>;
type CartLine = { product: Product; cantidad: number };

const LIST_PREFIX = 'mercadiyos:lista';

function listKey(slug: string, branchId: number | null): string {
    return `${LIST_PREFIX}:${slug}:${branchId ?? 0}`;
}

function readList(slug: string, branchId: number | null): Cart {
    if (typeof window === 'undefined') {
        return {};
    }

    try {
        const raw = window.localStorage.getItem(listKey(slug, branchId));
        const parsed = raw ? (JSON.parse(raw) as Cart) : {};

        return parsed && typeof parsed === 'object' ? parsed : {};
    } catch {
        return {};
    }
}

function writeList(slug: string, branchId: number | null, cart: Cart): void {
    try {
        const key = listKey(slug, branchId);

        if (Object.keys(cart).length === 0) {
            window.localStorage.removeItem(key);
        } else {
            window.localStorage.setItem(key, JSON.stringify(cart));
        }
    } catch {
        // Almacenamiento no disponible (modo privado): la lista vive solo en memoria.
    }
}

function buildListMessage(negocio: string, lines: CartLine[], total: number, tipoEntrega: 'R' | 'D', direccion: string, asOrder: boolean): string {
    const items = lines.map((line) => `• ${line.cantidad} × ${line.product.nombre} (${money(Number(line.product.precio) * line.cantidad)})`).join('\n');
    const entrega = tipoEntrega === 'D' ? `A domicilio: ${direccion || 'te comparto la dirección'}` : 'Paso a recoger';
    const intro = asOrder
        ? `Hola, quiero hacer este pedido en ${negocio}:`
        : `Hola, vi su catálogo en Mercadi-yos. ¿Tienen disponible lo siguiente?`;

    return `${intro}\n\n${items}\n\nTotal aproximado: ${money(total)}\nEntrega: ${entrega}`;
}

async function shareBusiness(name: string) {
    const url = window.location.href;

    try {
        if (navigator.share) {
            await navigator.share({ title: name, text: `${name} en Mercadi-yos`, url });

            return;
        }

        await navigator.clipboard.writeText(url);
        toast.success('Enlace copiado. Ya puedes compartirlo.');
    } catch (error) {
        if ((error as DOMException)?.name !== 'AbortError') {
            toast.error('No se pudo compartir el enlace.');
        }
    }
}

export default function BusinessShow({ business, branches, products, reviews = [], paymentMethods = [], notice = null, ordersEnabled = false, canOrder, canReview }: Props) {
    const page = usePage();
    const errors = (page.props.errors as Record<string, string> | undefined) ?? {};

    const [branchId, setBranchId] = useState<number | null>(branches[0]?.id ?? null);
    const [cart, setCart] = useState<Cart>({});
    const [checkoutOpen, setCheckoutOpen] = useState(false);
    const [menuOpen, setMenuOpen] = useState(false);
    const [tipoElegido, setTipoEntrega] = useState<'R' | 'D'>('R');
    const [direccion, setDireccion] = useState('');
    const [processing, setProcessing] = useState(false);
    const [now, setNow] = useState(() => new Date());

    const currentBranch = useMemo(() => branches.find((branch) => branch.id === branchId) ?? null, [branches, branchId]);
    const status = scheduleStatus(currentBranch?.horario_dias, notice, now);
    const tipoEntrega: 'R' | 'D' = currentBranch?.entrega_domicilio ? tipoElegido : 'R';

    // Cada sucursal tiene su propia lista guardada en el dispositivo.
    const changeBranch = (id: number) => {
        setBranchId(id);
        setCart(readList(business.slug, id));
    };

    // La lista guardada solo existe en el navegador: se lee al montar para
    // que el HTML de SSR y el primer render del cliente coincidan.
    useEffect(() => {
        // eslint-disable-next-line react-hooks/set-state-in-effect -- sincroniza con localStorage tras hidratar
        setCart(readList(business.slug, branches[0]?.id ?? null));
    }, [business.slug, branches]);

    const updateCart = (next: Cart, forBranch: number | null = branchId) => {
        setCart(next);
        writeList(business.slug, forBranch, next);
    };

    useEffect(() => {
        const timer = window.setInterval(() => setNow(new Date()), 60_000);

        return () => window.clearInterval(timer);
    }, []);

    const branchProducts = useMemo(() => products.filter((product) => product.branch_id === branchId), [products, branchId]);

    const categories = useMemo(() => {
        const groups = new Map<string, Product[]>();
        branchProducts.forEach((product) => {
            const list = groups.get(product.categoria) ?? [];
            list.push(product);
            groups.set(product.categoria, list);
        });

        return Array.from(groups.entries());
    }, [branchProducts]);

    const cartLines = useMemo(
        () =>
            Object.entries(cart)
                .map(([id, cantidad]) => {
                    const product = branchProducts.find((item) => item.id === Number(id));

                    if (!product || product.agotado || cantidad < 1) {
                        return null;
                    }

                    return { product, cantidad };
                })
                .filter((line): line is CartLine => line !== null),
        [cart, branchProducts],
    );

    const total = cartLines.reduce((sum, line) => sum + Number(line.product.precio) * line.cantidad, 0);
    const itemCount = cartLines.reduce((sum, line) => sum + line.cantidad, 0);
    const needsAddress = tipoEntrega === 'D' && direccion.trim() === '';
    const belowMinimum = Boolean(currentBranch && currentBranch.pedido_minimo > 0 && total < currentBranch.pedido_minimo);

    const addToCart = (productId: number) => {
        updateCart({ ...cart, [productId]: Math.min(99, (cart[productId] ?? 0) + 1) });
    };

    const removeFromCart = (productId: number) => {
        const next = { ...cart, [productId]: (cart[productId] ?? 0) - 1 };

        if (next[productId] <= 0) {
            delete next[productId];
        }

        updateCart(next);
    };

    const submitOrder = () => {
        if (!canOrder || !branchId || cartLines.length === 0) {
            return;
        }

        setProcessing(true);
        router.post(
            `/negocios/${business.slug}/pedidos`,
            {
                branch_id: branchId,
                tipo_entrega: tipoEntrega,
                direccion_entrega: tipoEntrega === 'D' ? direccion : null,
                items: cartLines.map((line) => ({ producto_id: line.product.id, cantidad: line.cantidad })),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    updateCart({});
                    setCheckoutOpen(false);
                    setDireccion('');
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const directions = currentBranch
        ? directionsUrl(currentBranch.latitud, currentBranch.longitud, currentBranch.direccion)
        : null;
    const callHref = phoneUrl(currentBranch?.telefono);

    return (
        <>
            <Head title={business.nombre} />
            <AppLayout className="market-shell business-page" backHref="/#negocios" backLabel="Volver a negocios" title={business.nombre}>

                <main className="business-profile">
                    <section className="business-profile-hero">
                        <div className="business-profile-mark">
                            {business.logo_url ? <img src={business.logo_url} alt={`Logo de ${business.nombre}`} /> : <span>{business.nombre.slice(0, 1).toUpperCase()}</span>}
                        </div>
                        <div>
                            <p className="eyebrow">{business.tipo}</p>
                            <h1>{business.nombre}</h1>
                            <p className="hero-text">{business.descripcion || 'Una propuesta local lista para conocerse.'}</p>
                            {currentBranch ? (
                                <p className={`open-status open-status--${status.state}`}>
                                    <i aria-hidden="true" /> {status.label}
                                </p>
                            ) : null}
                            {currentBranch?.horario ? (
                                <p className="business-meta-line">
                                    <Icon name="clock" size={18} /> <span><strong>Horario:</strong> {currentBranch.horario}</span>
                                </p>
                            ) : null}
                            {currentBranch?.direccion ? (
                                <p className="business-meta-line">
                                    <Icon name="pin" size={18} /> <span>{currentBranch.direccion}</span>
                                </p>
                            ) : null}
                            <div className="business-actions">
                                {currentBranch?.telefono ? (
                                    <a
                                        href={whatsappUrl(currentBranch.telefono, `Hola, vi ${business.nombre} en Mercadi-yos y quiero preguntar por sus productos.`)}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="whatsapp-button"
                                        onClick={() => trackInteraction(business.slug, 'whatsapp')}
                                    >
                                        <WhatsappIcon /> Escríbenos
                                    </a>
                                ) : null}
                                {callHref ? (
                                    <a href={callHref} className="action-chip" onClick={() => trackInteraction(business.slug, 'llamada')}>
                                        <Icon name="phone" size={18} /> Llamar
                                    </a>
                                ) : null}
                                {directions ? (
                                    <a href={directions} target="_blank" rel="noopener noreferrer" className="action-chip" onClick={() => trackInteraction(business.slug, 'mapa')}>
                                        <Icon name="route" size={18} /> Cómo llegar
                                    </a>
                                ) : null}
                                <button
                                    type="button"
                                    className="action-chip"
                                    onClick={() => {
                                        trackInteraction(business.slug, 'compartir');
                                        void shareBusiness(business.nombre);
                                    }}
                                >
                                    <Icon name="share" size={18} /> Compartir
                                </button>
                            </div>
                        </div>
                    </section>

                    {notice ? (
                        <div className={`business-notice ${notice.tipo === 'C' ? 'is-closed' : ''}`} role="status">
                            <Icon name={notice.tipo === 'C' ? 'alert' : 'megaphone'} size={20} />
                            <div>
                                <strong>{notice.tipo === 'C' ? 'Aviso: hoy no abrimos' : 'Aviso del día'}</strong>
                                <p>{notice.texto}</p>
                            </div>
                        </div>
                    ) : null}

                    {branches.length > 1 ? (
                        <div className="branch-select-row" role="group" aria-label="Elegir sucursal">
                            <span>Sucursal:</span>
                            {branches.map((branch) => (
                                <button
                                    key={branch.id}
                                    type="button"
                                    className={`filter-chip ${branch.id === branchId ? 'active' : ''}`}
                                    aria-pressed={branch.id === branchId}
                                    onClick={() => changeBranch(branch.id)}
                                >
                                    {branch.nombre}
                                </button>
                            ))}
                        </div>
                    ) : null}

                    {currentBranch ? (
                        <section className="buying-info" aria-label="Cómo comprar">
                            <div>
                                <Icon name="store" size={20} />
                                <span>
                                    <strong>Entrega</strong>
                                    {currentBranch.entrega_domicilio
                                        ? `A domicilio${currentBranch.costo_envio > 0 ? ` · envío ${money(currentBranch.costo_envio)}` : ' · envío sin costo'} o recoger en sucursal`
                                        : 'Recoger en sucursal'}
                                    {currentBranch.entrega_domicilio && currentBranch.zonas.length > 0 ? <small>Zonas: {currentBranch.zonas.join(', ')}</small> : null}
                                </span>
                            </div>
                            <div>
                                <Icon name="bag" size={20} />
                                <span>
                                    <strong>Formas de pago</strong>
                                    {paymentMethods.length > 0 ? paymentMethods.join(' · ') : 'Consúltalas con el negocio'}
                                </span>
                            </div>
                            {currentBranch.pedido_minimo > 0 ? (
                                <div>
                                    <Icon name="info" size={20} />
                                    <span>
                                        <strong>Compra mínima</strong>
                                        {money(currentBranch.pedido_minimo)}
                                    </span>
                                </div>
                            ) : null}
                        </section>
                    ) : null}

                    {business.menu_imagen_url ? (
                        <section className="menu-photo">
                            <div>
                                <p className="eyebrow">Menú</p>
                                <h2>Foto del menú</h2>
                            </div>
                            <button type="button" className="menu-photo-button" onClick={() => setMenuOpen(true)} aria-label="Ver la foto del menú en grande">
                                <img src={business.menu_imagen_url} alt={`Menú de ${business.nombre}`} loading="lazy" decoding="async" />
                            </button>
                        </section>
                    ) : null}

                    {branches.length === 0 ? (
                        <div className="empty-state">
                            <span className="empty-mark"><Icon name="store" size={40} /></span>
                            <h3>Sin sucursales activas</h3>
                            <p>Este negocio todavía no tiene sucursales publicadas.</p>
                        </div>
                    ) : categories.length === 0 ? (
                        business.menu_imagen_url ? null : (
                            <div className="empty-state">
                                <span className="empty-mark"><Icon name="box" size={40} /></span>
                                <h3>Catálogo por estrenarse</h3>
                                <p>Este negocio todavía no publica productos en esta sucursal. Escríbele para preguntar qué tiene hoy.</p>
                            </div>
                        )
                    ) : (
                        <div className="menu-categories">
                            <p className="list-hint">
                                <Icon name="plus" size={16} /> Agrega productos a <strong>{ordersEnabled ? 'tu pedido' : 'tu lista'}</strong> y {ordersEnabled ? 'envíalo desde aquí' : 'mándala por WhatsApp para confirmar disponibilidad'}.
                            </p>
                            {categories.map(([categoria, items]) => (
                                <section key={categoria} className="menu-category">
                                    <h2>{categoria}</h2>
                                    <div className="menu-grid">
                                        {items.map((product) => {
                                            const cantidad = product.agotado ? 0 : cart[product.id] ?? 0;

                                            return (
                                                <article key={product.id} className={`menu-item ${product.agotado ? 'is-sold-out' : ''}`}>
                                                    {product.imagen ? <img src={product.imagen} alt="" className="menu-item-image" loading="lazy" decoding="async" /> : null}
                                                    <div className="menu-item-info">
                                                        <h3>{product.nombre}</h3>
                                                        <p>{product.descripcion || 'Sin descripción agregada.'}</p>
                                                        <strong>{money(product.precio)}</strong>
                                                        {product.agotado ? <span className="sold-out-badge">Agotado hoy</span> : null}
                                                    </div>
                                                    {product.agotado ? null : (
                                                        <div className="menu-item-qty">
                                                            {cantidad > 0 ? (
                                                                <>
                                                                    <button type="button" onClick={() => removeFromCart(product.id)} aria-label={`Quitar ${product.nombre}`}><Icon name="minus" size={18} /></button>
                                                                    <span aria-live="polite">{cantidad}</span>
                                                                </>
                                                            ) : null}
                                                            <button type="button" className="menu-item-add" onClick={() => addToCart(product.id)} aria-label={`Agregar ${product.nombre}`}><Icon name="plus" size={18} /></button>
                                                        </div>
                                                    )}
                                                </article>
                                            );
                                        })}
                                    </div>
                                </section>
                            ))}
                        </div>
                    )}

                    <ReviewsSection businessSlug={business.slug} reviews={reviews} canReview={canReview} />
                </main>

                {itemCount > 0 ? (
                    <div className="cart-bar" role="region" aria-label={ordersEnabled ? 'Tu pedido' : 'Tu lista'}>
                        <span className="cart-bar-summary">
                            <span className="cart-bar-count">{itemCount}</span>
                            <span>{itemCount === 1 ? 'producto' : 'productos'} · <strong>{money(total)}</strong></span>
                        </span>
                        <button type="button" className="button button-coral" onClick={() => setCheckoutOpen(true)}>
                            {ordersEnabled ? 'Ver pedido' : 'Ver mi lista'}
                        </button>
                    </div>
                ) : null}

                <Sheet
                    open={checkoutOpen}
                    onClose={() => setCheckoutOpen(false)}
                    eyebrow={ordersEnabled ? 'Confirmar pedido' : 'Mi lista'}
                    title={ordersEnabled ? '¿Cómo lo quieres recibir?' : 'Pregunta por WhatsApp'}
                    footer={
                        <>
                            <button type="button" className="button button-ghost" onClick={() => updateCart({})}>
                                Vaciar
                            </button>
                            {currentBranch?.telefono ? (
                                <a
                                    href={whatsappUrl(currentBranch.telefono, buildListMessage(business.nombre, cartLines, total, tipoEntrega, direccion, ordersEnabled))}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="whatsapp-button"
                                    aria-disabled={needsAddress}
                                    onClick={(event) => {
                                        if (needsAddress) {
                                            event.preventDefault();

                                            return;
                                        }

                                        trackInteraction(business.slug, 'lista');
                                    }}
                                >
                                    <WhatsappIcon /> Enviar por WhatsApp
                                </a>
                            ) : (
                                <span className="field-hint">Este negocio aún no registra WhatsApp.</span>
                            )}
                            {ordersEnabled ? (
                                canOrder ? (
                                    <button
                                        type="button"
                                        className="button button-coral"
                                        disabled={processing || needsAddress}
                                        onClick={submitOrder}
                                    >
                                        {processing ? 'Enviando…' : 'Enviar solicitud'}
                                    </button>
                                ) : (
                                    <a href="/login" className="button button-dark">Inicia sesión para pedir</a>
                                )
                            ) : null}
                        </>
                    }
                >
                    {!ordersEnabled ? (
                        <p className="sheet-hint">
                            Tu lista se queda guardada en este dispositivo. Al enviarla, el negocio te confirma disponibilidad, total y entrega por WhatsApp.
                        </p>
                    ) : null}
                    <OrderSummary
                        items={cartLines.map((line) => ({
                            nombre: line.product.nombre,
                            cantidad: line.cantidad,
                            subtotal: Number(line.product.precio) * line.cantidad,
                        }))}
                        total={total}
                    />
                    {belowMinimum && currentBranch ? (
                        <p className="field-hint sheet-hint">La compra mínima de este negocio es {money(currentBranch.pedido_minimo)}.</p>
                    ) : null}

                    {currentBranch?.entrega_domicilio ? (
                        <div className="delivery-choice" role="radiogroup" aria-label="Tipo de entrega">
                            <button type="button" role="radio" aria-checked={tipoEntrega === 'R'} className={tipoEntrega === 'R' ? 'active' : ''} onClick={() => setTipoEntrega('R')}>
                                <Icon name="store" size={20} /> Recoger en sucursal
                            </button>
                            <button type="button" role="radio" aria-checked={tipoEntrega === 'D'} className={tipoEntrega === 'D' ? 'active' : ''} onClick={() => setTipoEntrega('D')}>
                                <Icon name="route" size={20} /> Entrega a domicilio
                            </button>
                        </div>
                    ) : null}

                    {tipoEntrega === 'D' ? (
                        <label className="field field-wide">
                            <span>Dirección de entrega *</span>
                            <textarea rows={3} autoComplete="street-address" value={direccion} onChange={(event) => setDireccion(event.target.value)} placeholder="Calle, número, colonia, referencias" />
                            {errors.direccion_entrega ? <small className="field-error">{errors.direccion_entrega}</small> : null}
                        </label>
                    ) : null}
                    {errors.items ? <small className="field-error">{errors.items}</small> : null}
                    {errors.branch_id ? <small className="field-error">{errors.branch_id}</small> : null}
                    {needsAddress ? <p className="field-hint sheet-hint">Escribe la dirección para continuar.</p> : null}
                </Sheet>

                {business.menu_imagen_url ? (
                    <Sheet open={menuOpen} onClose={() => setMenuOpen(false)} eyebrow={business.nombre} title="Menú">
                        <img src={business.menu_imagen_url} alt={`Menú de ${business.nombre}`} className="menu-photo-full" />
                    </Sheet>
                ) : null}
            </AppLayout>
        </>
    );
}

function ReviewsSection({ businessSlug, reviews, canReview }: { businessSlug: string; reviews: Review[]; canReview: boolean }) {
    const [calificacion, setCalificacion] = useState<number>(5);
    const [hoverCalificacion, setHoverCalificacion] = useState<number | null>(null);
    const [comentario, setComentario] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [formError, setFormError] = useState<string | null>(null);

    const averageRating = useMemo(() => {
        if (reviews.length === 0) {
return null;
}

        const sum = reviews.reduce((acc, r) => acc + r.calificacion, 0);

        return (sum / reviews.length).toFixed(1);
    }, [reviews]);

    const ratingLabels: Record<number, string> = {
        1: 'Malo',
        2: 'Regular',
        3: 'Bueno',
        4: 'Muy bueno',
        5: 'Excelente',
    };

    const currentRating = hoverCalificacion ?? calificacion;

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();

        if (!comentario.trim()) {
            setFormError('Por favor escribe un comentario.');

            return;
        }

        setFormError(null);
        setSubmitting(true);

        router.post(
            `/negocios/${businessSlug}/resenas`,
            {
                calificacion,
                comentario: comentario.trim(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setComentario('');
                    setCalificacion(5);
                },
                onError: (errors) => {
                    const firstError = Object.values(errors)[0];

                    if (typeof firstError === 'string') {
                        setFormError(firstError);
                    }
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <section className="reviews-section">
            <div className="reviews-header">
                <div>
                    <p className="eyebrow">Comunidad y opiniones</p>
                    <h2>Comentarios y calificaciones</h2>
                </div>
                {averageRating !== null ? (
                    <div className="reviews-stats-badge">
                        <span className="reviews-star" aria-hidden="true">★</span>
                        <strong className="reviews-average">{averageRating}</strong>
                        <span className="reviews-count">
                            de 5 ({reviews.length} {reviews.length === 1 ? 'opinión' : 'opiniones'})
                        </span>
                    </div>
                ) : (
                    <span className="reviews-count">Aún no hay opiniones</span>
                )}
            </div>

            <div className="review-form-card">
                {canReview ? (
                    <>
                        <h3>Deja tu comentario y calificación</h3>
                        <form onSubmit={handleSubmit}>
                    <div>
                        <span className="field-label" id="rating-label">
                            Calificación *
                        </span>
                        <div className="rating-picker" role="radiogroup" aria-labelledby="rating-label">
                            {[1, 2, 3, 4, 5].map((star) => (
                                <button
                                    key={star}
                                    type="button"
                                    role="radio"
                                    aria-checked={star === calificacion}
                                    className={`rating-star-btn ${star <= currentRating ? 'active' : ''}`}
                                    onClick={() => setCalificacion(star)}
                                    onMouseEnter={() => setHoverCalificacion(star)}
                                    onMouseLeave={() => setHoverCalificacion(null)}
                                    aria-label={`Calificar con ${star} ${star === 1 ? 'estrella' : 'estrellas'}`}
                                >
                                    ★
                                </button>
                            ))}
                            <span className="rating-label">{ratingLabels[currentRating]}</span>
                        </div>
                    </div>

                    <label className="field field-wide review-comment-field">
                        <span>Comentario *</span>
                        <textarea
                            rows={3}
                            value={comentario}
                            onChange={(e) => {
                                setComentario(e.target.value);

                                if (formError) {
setFormError(null);
}
                            }}
                            placeholder="Cuéntanos sobre los productos, la atención o tu experiencia en este negocio..."
                            required
                        />
                        {formError ? <small className="field-error">{formError}</small> : null}
                    </label>

                    <div className="review-form-actions">
                        <button type="submit" className="button button-coral" disabled={submitting}>
                            {submitting ? 'Publicando…' : 'Publicar comentario'}
                        </button>
                    </div>
                        </form>
                    </>
                ) : (
                    <p className="review-login-hint">Para dejar una reseña necesitas una cuenta de cliente. <a href="/login">Inicia sesión</a>.</p>
                )}
            </div>

            {reviews.length > 0 ? (
                <div className="reviews-list">
                    {reviews.map((review) => {
                        const dateFormatted = new Date(review.fecha).toLocaleDateString('es-MX', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                        });

                        const initial = (review.usuario || 'C').charAt(0).toUpperCase();

                        return (
                            <article key={review.id} className="review-card">
                                <div className="review-card-top">
                                    <div className="review-user-info">
                                        <div className="review-avatar" aria-hidden="true">{initial}</div>
                                        <div>
                                            <span className="review-user-name">{review.usuario}</span>
                                            <div className="review-date">{dateFormatted}</div>
                                        </div>
                                    </div>
                                    <div className="review-stars" aria-label={`${review.calificacion} de 5 estrellas`}>
                                        {'★'.repeat(review.calificacion)}
                                        {'☆'.repeat(5 - review.calificacion)}
                                    </div>
                                </div>
                                <p className="review-comment">{review.comentario}</p>
                            </article>
                        );
                    })}
                </div>
            ) : (
                <div className="empty-state empty-state-compact">
                    <span className="empty-mark">★</span>
                    <h3>Sé el primero en calificar</h3>
                    <p>Comparte tu experiencia para que otros clientes conozcan este negocio.</p>
                </div>
            )}
        </section>
    );
}
