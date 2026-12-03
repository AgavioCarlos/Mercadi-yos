import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../../components/layout/AppLayout';
import OrderSummary from '../../components/OrderSummary';
import Icon from '../../components/ui/Icon';

type OrderItem = { nombre: string; cantidad: number; precio_unitario: number; subtotal: number };
type Order = {
    id: number;
    negocio: string;
    negocio_slug: string;
    sucursal: string;
    estatus: 'S' | 'C' | 'P' | 'T' | 'E' | 'X';
    tipo_entrega: 'D' | 'R';
    direccion_entrega: string | null;
    total: number;
    fecha: string;
    items: OrderItem[];
};

type Props = { orders: Order[]; success?: string; pedido_id?: number };

const statusLabels: Record<Order['estatus'], string> = {
    S: 'Solicitado',
    C: 'Confirmado',
    P: 'Preparando',
    T: 'En tránsito',
    E: 'Entregado',
    X: 'Rechazado',
};

const steps: Order['estatus'][] = ['S', 'C', 'P', 'T', 'E'];

function OrderProgress({ status }: { status: Order['estatus'] }) {
    if (status === 'X') {
        return <p className="order-progress-rejected"><Icon name="alert" size={16} /> El negocio no pudo atender este pedido.</p>;
    }

    const current = steps.indexOf(status);

    return (
        <ol className="order-progress" aria-label={`Estado: ${statusLabels[status]}`}>
            {steps.map((step, index) => (
                <li key={step} className={index <= current ? 'is-done' : ''} aria-current={index === current ? 'step' : undefined}>
                    <span className="order-progress-dot" />
                    <span className="order-progress-label">{statusLabels[step]}</span>
                </li>
            ))}
        </ol>
    );
}

export default function ClientOrders({ orders, pedido_id: propsPedidoId }: Props) {
    const page = usePage<{ pedido_id?: number }>();
    const pedidoId = propsPedidoId || page.props.pedido_id;

    return (
        <>
            <Head title="Mis pedidos" />
            <AppLayout className="market-shell">

                <main className="orders-page">
                    <div className="section-heading">
                        <div>
                            <p className="eyebrow">Tu actividad</p>
                            <h2>Mis pedidos</h2>
                        </div>
                        <span className="result-count">{orders.length} {orders.length === 1 ? 'pedido' : 'pedidos'}</span>
                    </div>


                    {orders.length === 0 ? (
                        <div className="empty-state">
                            <span className="empty-mark"><Icon name="bag" size={40} /></span>
                            <h3>Aún no has pedido nada</h3>
                            <p>Explora los negocios de tu zona y arma tu primer pedido.</p>
                            <Link href="/#negocios" className="button button-dark">Ver negocios</Link>
                        </div>
                    ) : (
                        <div className="orders-list">
                            {orders.map((order) => (
                                <article key={order.id} className={`order-card ${order.id === pedidoId ? 'is-new' : ''}`}>
                                    <div className="order-card-heading">
                                        <div>
                                            <Link href={`/negocios/${order.negocio_slug}`} className="business-title-link"><h3>{order.negocio}</h3></Link>
                                            <p className="order-meta">{order.sucursal} · {new Date(order.fecha).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })}</p>
                                        </div>
                                        <span className={`order-status order-status-${order.estatus}`}>{order.id === pedidoId ? 'Recién enviado' : statusLabels[order.estatus]}</span>
                                    </div>

                                    <OrderProgress status={order.estatus} />

                                    <OrderSummary items={order.items} total={order.total} />

                                    <p className="order-delivery">
                                        {order.tipo_entrega === 'D' ? `Entrega a domicilio · ${order.direccion_entrega ?? ''}` : 'Para recoger en sucursal'}
                                    </p>
                                </article>
                            ))}
                        </div>
                    )}
                </main>
            </AppLayout>
        </>
    );
}
