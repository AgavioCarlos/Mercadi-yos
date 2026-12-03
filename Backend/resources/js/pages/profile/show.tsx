import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import OrderSummary from '../../components/OrderSummary';
import ConfirmDialog from '../../components/ui/ConfirmDialog';
import Icon from '../../components/ui/Icon';

type User = {
    nombre: string;
    apellido_paterno: string | null;
    telefono: string | null;
    correo: string;
    usuario: string | null;
};

type Address = {
    id: number;
    alias: string | null;
    calle: string;
    numero_exterior: string | null;
    numero_interior: string | null;
    colonia: string | null;
    codigo_postal: string | null;
    ciudad: string | null;
    estado: string | null;
    referencias: string | null;
    es_principal: boolean;
};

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

type Props = {
    user: User;
    role: 'CLIENTE' | 'PROVEEDOR';
    addresses?: Address[];
    orders: Order[] | null;
    success?: string;
};

type Tab = 'info' | 'password' | 'direcciones' | 'pedidos';

const statusLabels: Record<Order['estatus'], string> = {
    S: 'Solicitado',
    C: 'Confirmado',
    P: 'Preparando',
    T: 'En tránsito',
    E: 'Entregado',
    X: 'Rechazado',
};

export default function ProfileShow({ user, role, addresses = [], orders }: Props) {
    const [tab, setTab] = useState<Tab>('info');
    const backHref = role === 'PROVEEDOR' ? '/dashboard' : '/home';

    return (
        <>
            <Head title="Mi perfil" />
            <AppLayout variant={role === 'PROVEEDOR' ? 'provider' : 'public'} className="market-shell" backHref={backHref} backLabel="Volver" title="Mi perfil">

                <main className="profile-page">
                    <p className="eyebrow">Tu cuenta</p>
                    <h1>Mi perfil</h1>

                    <div className="segmented segmented-scroll" role="tablist" aria-label="Secciones del perfil">
                        {([
                            ['info', 'Información'],
                            ['password', 'Contraseña'],
                            ['direcciones', 'Direcciones'],
                            ...(orders !== null ? [['pedidos', 'Pedidos']] : []),
                        ] as [Tab, string][]).map(([id, label]) => (
                            <button key={id} type="button" role="tab" aria-selected={tab === id} className={`segmented-item ${tab === id ? 'is-active' : ''}`} onClick={() => setTab(id)}>
                                {label}
                            </button>
                        ))}
                    </div>

                    {tab === 'info' ? <InfoForm user={user} /> : null}
                    {tab === 'password' ? <PasswordForm /> : null}
                    {tab === 'direcciones' ? <AddressesSection addresses={addresses} /> : null}
                    {tab === 'pedidos' && orders !== null ? <OrdersList orders={orders} /> : null}
                </main>
            </AppLayout>
        </>
    );
}

function InfoForm({ user }: { user: User }) {
    const { data, setData, post, processing, errors, recentlySuccessful } = useForm({
        nombre: user.nombre,
        apellido_paterno: user.apellido_paterno ?? '',
        telefono: user.telefono ?? '',
        correo: user.correo,
        usuario: user.usuario ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/perfil', { preserveScroll: true });
    };

    return (
        <form className="branch-settings-card" onSubmit={submit}>
            <div className="branch-settings-heading">
                <div><h3>Datos personales</h3></div>
                {recentlySuccessful ? <span className="operation-status" role="status">Guardado ✓</span> : null}
            </div>

            <div className="field-grid">
                <label className="field">
                    <span>Nombre *</span>
                    <input value={data.nombre} onChange={(event) => setData('nombre', event.target.value)} />
                    {errors.nombre ? <small className="field-error">{errors.nombre}</small> : null}
                </label>
                <label className="field">
                    <span>Apellido</span>
                    <input value={data.apellido_paterno} onChange={(event) => setData('apellido_paterno', event.target.value)} />
                    {errors.apellido_paterno ? <small className="field-error">{errors.apellido_paterno}</small> : null}
                </label>
                <label className="field">
                    <span>Teléfono</span>
                    <input type="tel" inputMode="tel" autoComplete="tel" value={data.telefono} onChange={(event) => setData('telefono', event.target.value)} />
                    {errors.telefono ? <small className="field-error">{errors.telefono}</small> : null}
                </label>
                <label className="field">
                    <span>Correo *</span>
                    <input type="email" inputMode="email" autoComplete="email" autoCapitalize="none" spellCheck={false} value={data.correo} onChange={(event) => setData('correo', event.target.value)} />
                    {errors.correo ? <small className="field-error">{errors.correo}</small> : null}
                </label>
                <label className="field">
                    <span>Usuario</span>
                    <input autoComplete="username" autoCapitalize="none" spellCheck={false} value={data.usuario} onChange={(event) => setData('usuario', event.target.value)} placeholder="Para iniciar sesión sin tu correo" />
                    {errors.usuario ? <small className="field-error">{errors.usuario}</small> : null}
                </label>
            </div>

            <div className="form-actions">
                <button type="submit" className="button button-coral" disabled={processing}>{processing ? 'Guardando…' : 'Guardar cambios'}</button>
            </div>
        </form>
    );
}

function PasswordForm() {
    const { data, setData, post, processing, errors, reset, recentlySuccessful } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/perfil/password', {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <form className="branch-settings-card" onSubmit={submit}>
            <div className="branch-settings-heading">
                <div><h3>Cambiar contraseña</h3></div>
                {recentlySuccessful ? <span className="operation-status" role="status">Guardado ✓</span> : null}
            </div>

            <div className="field-grid">
                <label className="field field-wide">
                    <span>Contraseña actual *</span>
                    <input type="password" autoComplete="current-password" value={data.current_password} onChange={(event) => setData('current_password', event.target.value)} />
                    {errors.current_password ? <small className="field-error">{errors.current_password}</small> : null}
                </label>
                <label className="field">
                    <span>Nueva contraseña *</span>
                    <input type="password" autoComplete="new-password" value={data.password} onChange={(event) => setData('password', event.target.value)} />
                    {errors.password ? <small className="field-error">{errors.password}</small> : null}
                </label>
                <label className="field">
                    <span>Confirmar contraseña *</span>
                    <input type="password" autoComplete="new-password" value={data.password_confirmation} onChange={(event) => setData('password_confirmation', event.target.value)} />
                </label>
            </div>

            <div className="form-actions">
                <button type="submit" className="button button-coral" disabled={processing}>{processing ? 'Guardando…' : 'Actualizar contraseña →'}</button>
            </div>
        </form>
    );
}

function OrdersList({ orders }: { orders: Order[] }) {
    if (orders.length === 0) {
        return (
            <div className="empty-state">
                <span className="empty-mark">＋</span>
                <h3>Aún no has pedido nada</h3>
                <p>Explora los negocios de tu zona y arma tu primer pedido.</p>
                <Link href="/home" className="button button-dark">Ver negocios</Link>
            </div>
        );
    }

    return (
        <div className="orders-list">
            {orders.map((order) => (
                <article key={order.id} className="order-card">
                    <div className="order-card-heading">
                        <div>
                            <Link href={`/negocios/${order.negocio_slug}`} className="business-title-link"><h3>{order.negocio}</h3></Link>
                            <p className="order-meta">{order.sucursal} · {new Date(order.fecha).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })}</p>
                        </div>
                        <span className={`order-status order-status-${order.estatus}`}>{statusLabels[order.estatus]}</span>
                    </div>

                    <OrderSummary items={order.items} total={order.total} />

                    <p className="order-delivery">
                        {order.tipo_entrega === 'D' ? `Entrega a domicilio · ${order.direccion_entrega ?? ''}` : 'Para recoger en sucursal'}
                    </p>
                </article>
            ))}
        </div>
    );
}

function AddressesSection({ addresses }: { addresses: Address[] }) {
    const [adding, setAdding] = useState(addresses.length === 0);

    return (
        <div className="profile-addresses-section">
            <div className="branch-settings-card">
                <div className="branch-settings-heading">
                    <div>
                        <h3>Mis direcciones</h3>
                        <p className="section-subtitle">
                            Direcciones para recibir tus entregas a domicilio.
                        </p>
                    </div>
                    <button
                        type="button"
                        className={`button button-sm ${adding ? 'button-ghost' : 'button-coral'}`}
                        onClick={() => setAdding((prev) => !prev)}
                        aria-expanded={adding}
                    >
                        <Icon name={adding ? 'close' : 'plus'} size={18} /> {adding ? 'Cerrar' : 'Nueva dirección'}
                    </button>
                </div>

                {adding ? <AddressForm onDone={() => setAdding(false)} isFirst={addresses.length === 0} /> : null}

                {addresses.length === 0 && !adding ? (
                    <div className="empty-state empty-state-compact">
                        <span className="empty-mark"><Icon name="pin" size={40} /></span>
                        <h3>No tienes direcciones registradas</h3>
                        <p>Agrega tu primera dirección para agilizar tus pedidos a domicilio.</p>
                        <button type="button" className="button button-coral" onClick={() => setAdding(true)}>
                            Agregar dirección
                        </button>
                    </div>
                ) : (
                    <div className="addresses-list">
                        {addresses.map((address) => (
                            <AddressCard key={address.id} address={address} />
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}

function AddressCard({ address }: { address: Address }) {
    const [deleting, setDeleting] = useState(false);
    const [settingDefault, setSettingDefault] = useState(false);

    const markDefault = () => {
        setSettingDefault(true);
        router.post(`/perfil/direcciones/${address.id}/principal`, {}, {
            preserveScroll: true,
            onFinish: () => setSettingDefault(false),
        });
    };

    const [confirming, setConfirming] = useState(false);

    const remove = () => {
        setDeleting(true);
        router.post(`/perfil/direcciones/${address.id}/eliminar`, {}, {
            preserveScroll: true,
            onFinish: () => {
                setDeleting(false);
                setConfirming(false);
            },
        });
    };

    return (
        <div className={`address-item-card ${address.es_principal ? 'is-default' : ''}`}>
            <div className="address-item-top">
                <div className="address-item-title">
                    <strong>{address.alias || 'Dirección de entrega'}</strong>
                    {address.es_principal ? <span className="badge badge-success">Principal</span> : null}
                </div>
                <div className="address-item-actions">
                    {!address.es_principal ? (
                        <button type="button" className="text-button" onClick={markDefault} disabled={settingDefault}>
                            {settingDefault ? 'Guardando…' : 'Hacer principal'}
                        </button>
                    ) : null}
                    <button type="button" className="text-button text-button-danger" onClick={() => setConfirming(true)} disabled={deleting}>
                        {deleting ? 'Eliminando…' : 'Eliminar'}
                    </button>
                </div>
            </div>

            <p className="address-item-line">
                {address.calle} {address.numero_exterior ? `#${address.numero_exterior}` : ''} {address.numero_interior ? `Int. ${address.numero_interior}` : ''}
            </p>
            <p className="address-item-meta">
                {[address.colonia, address.codigo_postal ? `C.P. ${address.codigo_postal}` : null, address.ciudad, address.estado].filter(Boolean).join(', ')}
            </p>
            {address.referencias ? (
                <p className="address-item-meta address-item-ref">Referencias: {address.referencias}</p>
            ) : null}

            <ConfirmDialog
                open={confirming}
                title="¿Eliminar esta dirección?"
                confirmLabel="Eliminar"
                tone="danger"
                processing={deleting}
                onCancel={() => setConfirming(false)}
                onConfirm={remove}
            >
                <p>{address.alias || address.calle} dejará de aparecer al hacer pedidos a domicilio.</p>
            </ConfirmDialog>
        </div>
    );
}

function AddressForm({ onDone, isFirst }: { onDone: () => void; isFirst: boolean }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        alias: '',
        calle: '',
        numero_exterior: '',
        numero_interior: '',
        colonia: '',
        codigo_postal: '',
        ciudad: '',
        estado: '',
        referencias: '',
        es_principal: isFirst,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/perfil/direcciones', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onDone();
            },
        });
    };

    return (
        <form onSubmit={submit} className="address-form">
            <h4 className="address-form-title">
                Agregar nueva dirección
            </h4>
            <div className="field-grid">
                <label className="field">
                    <span>Alias (ej. Casa, Trabajo, Oficina)</span>
                    <input
                        value={data.alias}
                        onChange={(e) => setData('alias', e.target.value)}
                        placeholder="Ej. Casa, Trabajo"
                    />
                    {errors.alias ? <small className="field-error">{errors.alias}</small> : null}
                </label>
                <label className="field">
                    <span>Calle *</span>
                    <input
                        autoComplete="address-line1" value={data.calle}
                        onChange={(e) => setData('calle', e.target.value)}
                        placeholder="Calle principal"
                        required
                    />
                    {errors.calle ? <small className="field-error">{errors.calle}</small> : null}
                </label>
                <label className="field">
                    <span>Número exterior</span>
                    <input
                        value={data.numero_exterior}
                        onChange={(e) => setData('numero_exterior', e.target.value)}
                        placeholder="Ej. 123"
                    />
                    {errors.numero_exterior ? <small className="field-error">{errors.numero_exterior}</small> : null}
                </label>
                <label className="field">
                    <span>Número interior</span>
                    <input
                        value={data.numero_interior}
                        onChange={(e) => setData('numero_interior', e.target.value)}
                        placeholder="Ej. Depto 4B"
                    />
                    {errors.numero_interior ? <small className="field-error">{errors.numero_interior}</small> : null}
                </label>
                <label className="field">
                    <span>Colonia</span>
                    <input
                        autoComplete="address-level3" value={data.colonia}
                        onChange={(e) => setData('colonia', e.target.value)}
                        placeholder="Colonia o fraccionamiento"
                    />
                    {errors.colonia ? <small className="field-error">{errors.colonia}</small> : null}
                </label>
                <label className="field">
                    <span>Código Postal</span>
                    <input
                        inputMode="numeric" autoComplete="postal-code" value={data.codigo_postal}
                        onChange={(e) => setData('codigo_postal', e.target.value)}
                        placeholder="Ej. 93695"
                    />
                    {errors.codigo_postal ? <small className="field-error">{errors.codigo_postal}</small> : null}
                </label>
                <label className="field">
                    <span>Ciudad / Municipio</span>
                    <input
                        autoComplete="address-level2" value={data.ciudad}
                        onChange={(e) => setData('ciudad', e.target.value)}
                        placeholder="Ej. Plan de Arroyos"
                    />
                    {errors.ciudad ? <small className="field-error">{errors.ciudad}</small> : null}
                </label>
                <label className="field">
                    <span>Estado</span>
                    <input
                        autoComplete="address-level1" value={data.estado}
                        onChange={(e) => setData('estado', e.target.value)}
                        placeholder="Ej. Veracruz"
                    />
                    {errors.estado ? <small className="field-error">{errors.estado}</small> : null}
                </label>
                <label className="field field-wide">
                    <span>Referencias de entrega</span>
                    <textarea
                        rows={2}
                        value={data.referencias}
                        onChange={(e) => setData('referencias', e.target.value)}
                        placeholder="Fachada, entre calles, color de portón..."
                    />
                    {errors.referencias ? <small className="field-error">{errors.referencias}</small> : null}
                </label>
                {!isFirst ? (
                    <label className="toggle-row field-wide">
                        <input
                            type="checkbox"
                            className="switch"
                            checked={data.es_principal}
                            onChange={(e) => setData('es_principal', e.target.checked)}
                        />
                        <span>
                            Establecer como dirección principal
                        </span>
                    </label>
                ) : null}
            </div>

            <div className="form-actions">
                <button type="button" className="cancel-link" onClick={onDone}>
                    Cancelar
                </button>
                <button type="submit" className="button button-coral" disabled={processing}>
                    {processing ? 'Guardando…' : 'Guardar dirección'}
                </button>
            </div>
        </form>
    );
}
