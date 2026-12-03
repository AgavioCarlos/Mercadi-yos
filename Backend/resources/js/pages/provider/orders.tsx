import { Head, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import OrderSummary from '../../components/OrderSummary';
import Icon from '../../components/ui/Icon';

type OrderItem = { nombre: string; cantidad: number; precio_unitario: number; subtotal: number };
type OrderHistory = { estatus: OrderStatus; comentario: string | null; fecha: string };
type OrderStatus = 'S' | 'C' | 'P' | 'T' | 'E' | 'X';
type Order = {
    id: number;
    negocio: string;
    cliente: string;
    telefono: string | null;
    sucursal: string;
    estatus: OrderStatus;
    tipo_entrega: 'D' | 'R';
    direccion_entrega: string | null;
    total: number;
    fecha: string;
    items: OrderItem[];
    historial: OrderHistory[];
};

type Props = { orders: Order[] };

const statusLabels: Record<OrderStatus, string> = {
    S: 'Solicitado',
    C: 'Confirmado',
    P: 'Preparando',
    T: 'En tránsito',
    E: 'Entregado',
    X: 'Rechazado',
};

type Filter = 'activos' | 'nuevos' | 'cerrados' | 'todos';

const filters: { id: Filter; label: string; statuses: OrderStatus[] | null }[] = [
    { id: 'activos', label: 'En curso', statuses: ['S', 'C', 'P', 'T'] },
    { id: 'nuevos', label: 'Nuevos', statuses: ['S'] },
    { id: 'cerrados', label: 'Cerrados', statuses: ['E', 'X'] },
    { id: 'todos', label: 'Todos', statuses: null },
];

export default function ProviderOrders({ orders }: Props) {
    const [processingId, setProcessingId] = useState<number | null>(null);
    const [filter, setFilter] = useState<Filter>('activos');
    const [refreshing, setRefreshing] = useState(false);

    const counts = useMemo(
        () =>
            Object.fromEntries(
                filters.map((item) => [
                    item.id,
                    item.statuses === null ? orders.length : orders.filter((order) => item.statuses?.includes(order.estatus)).length,
                ]),
            ) as Record<Filter, number>,
        [orders],
    );

    const visibleOrders = useMemo(() => {
        const statuses = filters.find((item) => item.id === filter)?.statuses ?? null;

        return statuses === null ? orders : orders.filter((order) => statuses.includes(order.estatus));
    }, [orders, filter]);

    const refresh = () => {
        setRefreshing(true);
        router.reload({ only: ['orders'], onFinish: () => setRefreshing(false) });
    };

    const updateOrderStatus = (orderId: number, status: OrderStatus, comentario?: string) => {
        setProcessingId(orderId);
        router.post(
            `/dashboard/pedidos/${orderId}/estado`,
            { status, comentario },
            {
                preserveScroll: true,
                onFinish: () => setProcessingId(null),
            },
        );
    };

    return (
        <>
            <Head title="Pedidos" />
            <AppLayout variant="provider" className="provider-shell">

                <main className="provider-section-page orders-page">
                    <div className="products-page-heading">
                        <div>
                            <p className="eyebrow">Operación</p>
                            <h1>Pedidos</h1>
                            <p className="provider-page-description">Historial y estado actual de los pedidos de tus negocios.</p>
                        </div>
                        <button type="button" className="button button-ghost button-sm" onClick={refresh} disabled={refreshing}>
                            <Icon name="refresh" size={18} className={refreshing ? 'spin' : ''} /> {refreshing ? 'Actualizando…' : 'Actualizar'}
                        </button>
                    </div>

                    <div className="segmented" role="tablist" aria-label="Filtrar pedidos">
                        {filters.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                role="tab"
                                aria-selected={filter === item.id}
                                className={`segmented-item ${filter === item.id ? 'is-active' : ''}`}
                                onClick={() => setFilter(item.id)}
                            >
                                {item.label}
                                <span className="segmented-count">{counts[item.id]}</span>
                            </button>
                        ))}
                    </div>

                    {visibleOrders.length === 0 ? (
                        <div className="provider-placeholder">
                            <span className="empty-mark"><Icon name="bag" size={34} /></span>
                            <h2>{orders.length === 0 ? 'Todavía no hay pedidos' : 'Nada por aquí'}</h2>
                            <p>{orders.length === 0 ? 'Los pedidos aparecerán aquí cuando un cliente realice una compra.' : 'No hay pedidos en este filtro.'}</p>
                        </div>
                    ) : (
                        <div className="orders-list">
                            {visibleOrders.map((order) => (
                                <article key={order.id} className="order-card">
                                    <div className="order-card-heading">
                                        <div>
                                            <h3>{order.cliente}</h3>
                                            <p className="order-meta">
                                                Pedido #{order.id} · {order.negocio} · {order.sucursal} · {new Date(order.fecha).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })}
                                            </p>
                                        </div>
                                        <span className={`order-status order-status-${order.estatus}`}>{statusLabels[order.estatus]}</span>
                                    </div>

                                    <p className="order-delivery">
                                        {order.telefono ? <a href={`tel:${order.telefono}`} className="order-phone"><Icon name="phone" size={16} /> {order.telefono}</a> : 'Sin teléfono registrado'} · {order.tipo_entrega === 'D' ? `Entrega a domicilio · ${order.direccion_entrega ?? ''}` : 'Para recoger en sucursal'}
                                    </p>

                                    <OrderSummary items={order.items} total={order.total} />

                                    {order.estatus !== 'E' && order.estatus !== 'X' ? (
                                        <div className="order-card-actions">
                                            {order.estatus === 'S' ? (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="order-action-btn order-action-primary"
                                                        disabled={processingId === order.id}
                                                        onClick={() => updateOrderStatus(order.id, 'C')}
                                                    >
                                                        {processingId === order.id ? 'Actualizando...' : 'Confirmar'}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="order-action-btn order-action-danger"
                                                        disabled={processingId === order.id}
                                                        onClick={() => updateOrderStatus(order.id, 'X')}
                                                    >
                                                        Rechazar
                                                    </button>
                                                </>
                                            ) : null}

                                            {order.estatus === 'C' ? (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="order-action-btn order-action-primary"
                                                        disabled={processingId === order.id}
                                                        onClick={() => updateOrderStatus(order.id, 'P')}
                                                    >
                                                        {processingId === order.id ? 'Actualizando...' : 'En preparación'}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="order-action-btn order-action-danger"
                                                        disabled={processingId === order.id}
                                                        onClick={() => updateOrderStatus(order.id, 'X')}
                                                    >
                                                        Rechazar
                                                    </button>
                                                </>
                                            ) : null}

                                            {order.estatus === 'P' ? (
                                                <button
                                                    type="button"
                                                    className="order-action-btn order-action-primary"
                                                    disabled={processingId === order.id}
                                                    onClick={() => updateOrderStatus(order.id, 'T')}
                                                >
                                                    {processingId === order.id ? 'Actualizando...' : 'Listo'}
                                                </button>
                                            ) : null}

                                            {order.estatus === 'T' ? (
                                                <button
                                                    type="button"
                                                    className="order-action-btn order-action-primary"
                                                    disabled={processingId === order.id}
                                                    onClick={() => updateOrderStatus(order.id, 'E')}
                                                >
                                                    {processingId === order.id ? 'Actualizando...' : 'Entregado'}
                                                </button>
                                            ) : null}
                                        </div>
                                    ) : null}

                                    <details className="order-history">
                                        <summary>Historial del pedido</summary>
                                        {order.historial.length === 0 ? (
                                            <p>Sin movimientos registrados.</p>
                                        ) : (
                                            <ol>
                                                {order.historial.map((entry, index) => (
                                                    <li key={`${entry.estatus}-${entry.fecha}-${index}`}>
                                                        <span className={`order-history-dot order-status-${entry.estatus}`} />
                                                        <div>
                                                            <strong>{statusLabels[entry.estatus]}</strong>
                                                            {entry.comentario ? <p>{entry.comentario}</p> : null}
                                                            <time dateTime={entry.fecha}>{new Date(entry.fecha).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })}</time>
                                                        </div>
                                                    </li>
                                                ))}
                                            </ol>
                                        )}
                                    </details>
                                </article>
                            ))}
                        </div>
                    )}
                </main>
            </AppLayout>
        </>
    );
}
