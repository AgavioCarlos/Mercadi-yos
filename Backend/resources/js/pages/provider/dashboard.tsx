import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import OrderSummary from '../../components/OrderSummary';
import Icon from '../../components/ui/Icon';
import type { IconName } from '../../components/ui/Icon';
import Sheet from '../../components/ui/Sheet';
import { getEcho } from '../../echo';

type Provider = { nombre: string; apellido_paterno: string | null };
type InsightTotals = Record<'vista' | 'whatsapp' | 'llamada' | 'mapa' | 'compartir' | 'lista', number>;
type Insights = { d7: InsightTotals; d30: InsightTotals; diario: { fecha: string; vistas: number; contactos: number }[] };
type BusinessNotice = { texto: string; tipo: 'I' | 'C'; vence_en: string } | null;
type Business = {
    id: number;
    nombre: string;
    slug: string;
    descripcion: string | null;
    logo_url: string | null;
    plan: 'gratis' | 'catalogo' | 'pedidos';
    max_productos: number;
    productos_usados: number;
    estadisticas: Insights | null;
    aviso: BusinessNotice;
};
type PedidoItem = { nombre: string; cantidad: number; precio_unitario: number; subtotal: number };
type Pedido = {
    id: number;
    negocio_id: number;
    cliente: string;
    telefono: string | null;
    sucursal: string;
    tipo_entrega: 'D' | 'R';
    direccion_entrega: string | null;
    items: PedidoItem[];
    total: number;
    fecha: string;
};
type Props = {
    provider: Provider | null;
    businesses: Business[];
    stats: { branches: number; products: number; orders: number; views7: number };
    pendingOrders: Pedido[];
    ordersEnabled: boolean;
};

const PLAN_LABELS: Record<Business['plan'], string> = {
    gratis: 'Catálogo básico (gratis)',
    catalogo: 'Catálogo completo',
    pedidos: 'Pedidos + catálogo completo',
};

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export default function ProviderDashboard({ provider, businesses, stats, pendingOrders, ordersEnabled = false }: Props) {
    const [queue, setQueue] = useState<Pedido[]>(pendingOrders);
    const [ordersCount, setOrdersCount] = useState<number>(stats.orders);
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        setOrdersCount(stats.orders);
    }, [stats.orders]);

    useEffect(() => {
        setQueue(pendingOrders);
    }, [pendingOrders]);

    const fetchPendingOrders = async () => {
        try {
            const res = await fetch('/dashboard/pedidos', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                credentials: 'same-origin',
            });

            if (!res.ok) {
                return;
            }

            const data = await res.json();

            if (Array.isArray(data.pendingOrders)) {
                setQueue((prev) => {
                    const incomingIds = new Set(data.pendingOrders.map((p: Pedido) => p.id));
                    const stillPending = prev.filter((p) => incomingIds.has(p.id));
                    const prevIds = new Set(prev.map((p) => p.id));
                    const newItems = data.pendingOrders.filter((p: Pedido) => !prevIds.has(p.id));

                    if (newItems.length === 0 && stillPending.length === prev.length) {
                        return prev;
                    }

                    return [...stillPending, ...newItems];
                });

                if (typeof data.ordersCount === 'number') {
                    setOrdersCount(data.ordersCount);
                }
            }
        } catch (error) {
            console.error('Error al consultar pedidos:', error);
        }
    };

    useEffect(() => {
        if (!ordersEnabled) {
            return;
        }

        const interval = setInterval(() => {
            if (document.visibilityState === 'visible') {
                void fetchPendingOrders();
            }
        }, 5000);

        const handleVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                void fetchPendingOrders();
            }
        };

        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => {
            clearInterval(interval);
            document.removeEventListener('visibilitychange', handleVisibilityChange);
        };
    }, [ordersEnabled]);

    useEffect(() => {
        if (!ordersEnabled || businesses.length === 0) {
            return;
        }

        const echo = getEcho();
        const channels = businesses.map((business) => {
            const channel = echo.private(`negocio.${business.id}.pedidos`);

            channel.listen('.pedido.solicitado', (pedido: Pedido) => {
                setQueue((prev) => (prev.some((item) => item.id === pedido.id) ? prev : [...prev, pedido]));
                setOrdersCount((prev) => prev + 1);
            });
            channel.error((error: unknown) => {
                console.error(`No se pudo suscribir al canal de pedidos del negocio ${business.id}`, error);
            });

            return business.id;
        });

        return () => {
            channels.forEach((id) => echo.leave(`negocio.${id}.pedidos`));
        };
    }, [businesses, ordersEnabled]);

    const respond = (pedido: Pedido, action: 'confirmar' | 'rechazar') => {
        setProcessing(true);
        router.post(
            `/dashboard/pedidos/${pedido.id}/${action}`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setQueue((prev) => prev.filter((item) => item.id !== pedido.id));
                    setOrdersCount((prev) => Math.max(0, prev - 1));
                    void fetchPendingOrders();
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const current = queue[0] ?? null;

    return <>
        <Head title="Panel de proveedor" />
        <AppLayout variant="provider" className="provider-shell">
            <main className="provider-main">
                <div className="provider-welcome"><div><p className="eyebrow">Panel de proveedor</p><h1>Tu negocio, <em>en movimiento.</em></h1><p>{provider?.nombre ? `Hola, ${provider.nombre}. ` : ''}Mantén tu ficha al día para que la comunidad te encuentre.</p></div><span className="provider-date">Plan de Arroyos · Veracruz</span></div>
                <section className="provider-stats">
                    <Stat label="Sucursales activas" value={stats.branches} href="/dashboard/sucursales" />
                    <Stat label="Productos publicados" value={stats.products} href="/dashboard/productos" />
                    <Stat label="Visitas a tu ficha (7 días)" value={stats.views7} href="#estadisticas" />
                    {ordersEnabled ? <Stat label="Pedidos pendientes" value={ordersCount} href="/dashboard/pedidos" highlight={ordersCount > 0} /> : null}
                </section>
                <section className="provider-content"><div className="provider-section-heading"><div><p className="eyebrow">Gestión diaria</p><h2>Tu operación</h2></div></div><div className="provider-menu">
                    <ProviderMenu href="/dashboard/productos" icon="box" title="Productos" text="Administra catálogo, precios y productos agotados." />
                    {ordersEnabled ? <ProviderMenu href="/dashboard/pedidos" icon="bag" title="Pedidos" text="Revisa pedidos nuevos y actualiza su estado." /> : null}
                    <ProviderMenu href="/dashboard/sucursales" icon="store" title="Mi negocio" text="Horario por día, entregas, logo y foto del menú." />
                </div></section>
                <section className="provider-businesses" id="estadisticas">
                    <p className="eyebrow">Tus negocios</p>
                    {businesses.length === 0 ? <p className="provider-muted">Aún no tienes negocios activos.</p> : businesses.map((business) => <BusinessPanel key={business.id} business={business} />)}
                </section>
            </main>
        </AppLayout>

        <Sheet
            open={current !== null}
            onClose={() => undefined}
            dismissible={false}
            eyebrow="Nuevo pedido"
            title={current?.cliente || 'Cliente'}
            footer={current ? (
                <>
                    <button type="button" className="button button-ghost reject-button" disabled={processing} onClick={() => respond(current, 'rechazar')}>Rechazar</button>
                    <button type="button" className="button button-coral confirm-button" disabled={processing} onClick={() => respond(current, 'confirmar')}>{processing ? 'Enviando…' : 'Confirmar pedido'}</button>
                </>
            ) : null}
        >
            {current ? (
                <div className="incoming-order">
                    <div className="incoming-order-meta">
                        {current.telefono ? (
                            <a href={`tel:${current.telefono}`} className="incoming-order-phone"><Icon name="phone" size={18} /> {current.telefono}</a>
                        ) : <span>Sin teléfono registrado</span>}
                        <span>{current.sucursal}</span>
                        <span>{current.tipo_entrega === 'D' ? `Domicilio · ${current.direccion_entrega ?? ''}` : 'Recoger en sucursal'}</span>
                    </div>
                    <OrderSummary items={current.items} total={current.total} />
                    {queue.length > 1 ? <p className="order-queue-note">{queue.length - 1} {queue.length - 1 === 1 ? 'pedido más' : 'pedidos más'} en espera</p> : null}
                </div>
            ) : null}
        </Sheet>
    </>;
}

function Stat({ label, value, href, highlight = false }: { label: string; value: number; href: string; highlight?: boolean }) {
 const className = `provider-stat ${highlight ? 'is-highlight' : ''}`;

 return href.startsWith('#')
     ? <a href={href} className={className}><strong>{value}</strong><span>{label}</span></a>
     : <Link href={href} className={className}><strong>{value}</strong><span>{label}</span></Link>;
}
function ProviderMenu({ href, icon, title, text }: { href: string; icon: IconName; title: string; text: string }) {
 return <Link href={href} className="provider-menu-item"><span className="menu-icon"><Icon name={icon} size={26} /></span><span><strong>{title}</strong><small>{text}</small></span><b><Icon name="chevron" size={20} /></b></Link>;
}

const INSIGHT_LABELS: { key: keyof InsightTotals; label: string }[] = [
    { key: 'vista', label: 'Visitas a la ficha' },
    { key: 'whatsapp', label: 'Mensajes por WhatsApp' },
    { key: 'lista', label: 'Listas enviadas' },
    { key: 'llamada', label: 'Llamadas' },
    { key: 'mapa', label: 'Cómo llegar' },
    { key: 'compartir', label: 'Veces compartida' },
];

function BusinessPanel({ business }: { business: Business }) {
    const [range, setRange] = useState<'d7' | 'd30'>('d7');
    const totals = business.estadisticas?.[range];
    const daily = business.estadisticas?.diario ?? [];
    const peak = Math.max(1, ...daily.map((day) => day.vistas + day.contactos));
    const usage = Math.min(100, Math.round((business.productos_usados / Math.max(1, business.max_productos)) * 100));

    return (
        <article className="provider-business provider-business--panel">
            <header className="provider-business-head">
                <div className="provider-business-mark">{business.logo_url ? <img src={business.logo_url} alt="" /> : business.nombre.slice(0, 1)}</div>
                <div>
                    <h3>{business.nombre}</h3>
                    <p className="plan-badge">{PLAN_LABELS[business.plan]}</p>
                </div>
                <div className="provider-business-links">
                    <a href={`/negocios/${business.slug}`} target="_blank" rel="noopener noreferrer" className="action-chip"><Icon name="external" size={16} /> Ver ficha</a>
                    <Link href={`/dashboard/negocios/${business.id}/cartel`} className="action-chip"><Icon name="download" size={16} /> Cartel con QR</Link>
                </div>
            </header>

            <div className="plan-usage">
                <div className="plan-usage-label">
                    <span>Productos publicados</span>
                    <strong>{business.productos_usados} de {business.max_productos}</strong>
                </div>
                <div className="plan-usage-bar" role="progressbar" aria-valuemin={0} aria-valuemax={business.max_productos} aria-valuenow={business.productos_usados} aria-label="Productos publicados">
                    <span style={{ width: `${usage}%` }} className={usage >= 100 ? 'is-full' : ''} />
                </div>
            </div>

            <NoticeForm business={business} />

            <div className="insights">
                <div className="insights-head">
                    <h4>Cómo te encuentran</h4>
                    <div className="segmented segmented--small" role="tablist" aria-label="Periodo">
                        <button type="button" role="tab" aria-selected={range === 'd7'} className={`segmented-item ${range === 'd7' ? 'is-active' : ''}`} onClick={() => setRange('d7')}>7 días</button>
                        <button type="button" role="tab" aria-selected={range === 'd30'} className={`segmented-item ${range === 'd30' ? 'is-active' : ''}`} onClick={() => setRange('d30')}>30 días</button>
                    </div>
                </div>
                {totals ? (
                    <>
                        <dl className="insights-grid">
                            {INSIGHT_LABELS.map((item) => (
                                <div key={item.key}>
                                    <dt>{item.label}</dt>
                                    <dd>{totals[item.key]}</dd>
                                </div>
                            ))}
                        </dl>
                        <div className="insights-chart" role="img" aria-label="Visitas y contactos por día en los últimos 30 días">
                            {daily.map((day) => (
                                <span key={day.fecha} title={`${day.fecha}: ${day.vistas} visitas, ${day.contactos} contactos`}>
                                    <i className="bar-views" style={{ height: `${(day.vistas / peak) * 100}%` }} />
                                    <i className="bar-contacts" style={{ height: `${(day.contactos / peak) * 100}%` }} />
                                </span>
                            ))}
                        </div>
                        <p className="insights-legend"><span className="legend-views" /> Visitas <span className="legend-contacts" /> Contactos (WhatsApp, llamadas, mapa, listas)</p>
                    </>
                ) : (
                    <p className="provider-muted">Aún no hay visitas registradas.</p>
                )}
            </div>
        </article>
    );
}

function NoticeForm({ business }: { business: Business }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        texto: '',
        tipo: 'I' as 'I' | 'C',
        duracion: 'hoy' as 'hoy' | '24h' | '3d',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(`/dashboard/negocios/${business.id}/aviso`, { preserveScroll: true, onSuccess: () => reset() });
    };

    const remove = () => router.post(`/dashboard/negocios/${business.id}/aviso/eliminar`, {}, { preserveScroll: true });

    return (
        <div className="notice-panel">
            <h4>Aviso del día</h4>
            {business.aviso ? (
                <div className={`business-notice ${business.aviso.tipo === 'C' ? 'is-closed' : ''}`}>
                    <Icon name="megaphone" size={18} />
                    <div>
                        <p>{business.aviso.texto}</p>
                        <small>Visible hasta {new Date(business.aviso.vence_en).toLocaleString('es-MX', { weekday: 'short', hour: '2-digit', minute: '2-digit' })}</small>
                    </div>
                    <button type="button" className="button button-ghost" onClick={remove}>Quitar</button>
                </div>
            ) : (
                <p className="provider-muted">Cuéntale a tus clientes qué hay hoy: «Ya salió el pan», «Hoy abrimos tarde», «Hay tamales hasta agotar».</p>
            )}
            <form onSubmit={submit} className="notice-form">
                <label className="field field-wide">
                    <span>Mensaje ({140 - data.texto.length} caracteres disponibles)</span>
                    <input value={data.texto} maxLength={140} onChange={(event) => setData('texto', event.target.value)} placeholder="Ej. Hoy hay mole de olla hasta agotar" />
                    {errors.texto ? <small className="field-error">{errors.texto}</small> : null}
                </label>
                <label className="field">
                    <span>Tipo</span>
                    <select value={data.tipo} onChange={(event) => setData('tipo', event.target.value as 'I' | 'C')}>
                        <option value="I">Informativo</option>
                        <option value="C">Hoy no abrimos</option>
                    </select>
                </label>
                <label className="field">
                    <span>Visible</span>
                    <select value={data.duracion} onChange={(event) => setData('duracion', event.target.value as 'hoy' | '24h' | '3d')}>
                        <option value="hoy">Hasta el fin del día</option>
                        <option value="24h">24 horas</option>
                        <option value="3d">3 días</option>
                    </select>
                </label>
                <div className="form-actions">
                    <button type="submit" className="button button-coral" disabled={processing || data.texto.trim() === ''}>{business.aviso ? 'Reemplazar aviso' : 'Publicar aviso'}</button>
                </div>
            </form>
        </div>
    );
}
