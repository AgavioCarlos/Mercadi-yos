import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import BranchLocationPicker from '../../../components/BranchLocationPicker';
import AppLayout from '../../../components/layout/AppLayout';
import ScheduleEditor from '../../../components/ScheduleEditor';
import Icon from '../../../components/ui/Icon';
import { compressImage } from '../../../lib/image';
import type { WeekSchedule } from '../../../lib/schedule';

type BusinessType = { id: number; nombre: string };

type Business = {
    id: number;
    nombre: string;
    descripcion: string | null;
    id_tipo_negocio: number;
    logo_url: string | null;
    menu_imagen_url: string | null;
    slug: string;
};

type Branch = {
    id: number;
    nombre: string;
    direccion: string;
    telefono: string | null;
    codigo_postal: string | null;
    latitud: number | null;
    longitud: number | null;
    horario: string | null;
    horario_dias: WeekSchedule | null;
    negocio: string;
    acepta_pedidos: boolean;
    entrega_domicilio: boolean;
    acepta_devoluciones: boolean;
    autoriza_pedidos_automaticamente: boolean;
    acepta_pedidos_programados: boolean;
    costo_envio: string;
    pedido_minimo: string;
};

type Props = { businesses: Business[]; businessTypes: BusinessType[]; branches: Branch[]; ordersEnabled: boolean; success?: string };

type Tab = 'negocios' | 'sucursales';

export default function ProviderBranchSettings({ businesses, businessTypes, branches, ordersEnabled = false }: Props) {
    const [tab, setTab] = useState<Tab>('negocios');

    return (
        <>
            <Head title="Configurar negocio" />
            <AppLayout variant="provider" className="provider-shell">
                <main className="provider-section-page">
                    <p className="eyebrow">Configuración</p>
                    <h1>Configurar negocio</h1>
                    <p className="provider-page-description">Ajusta los datos de tu negocio y cómo opera cada sucursal.</p>

                    <div className="segmented" role="tablist" aria-label="Sección de configuración">
                        <button type="button" role="tab" aria-selected={tab === 'negocios'} className={`segmented-item ${tab === 'negocios' ? 'is-active' : ''}`} onClick={() => setTab('negocios')}>
                            Negocios <span className="segmented-count">{businesses.length}</span>
                        </button>
                        <button type="button" role="tab" aria-selected={tab === 'sucursales'} className={`segmented-item ${tab === 'sucursales' ? 'is-active' : ''}`} onClick={() => setTab('sucursales')}>
                            Sucursales <span className="segmented-count">{branches.length}</span>
                        </button>
                    </div>

                    {tab === 'negocios' ? (
                        businesses.length === 0 ? (
                            <div className="provider-placeholder">
                                <span className="empty-mark"><Icon name="store" size={34} /></span>
                                <h2>Aún no tienes negocios</h2>
                                <p>Registra un negocio para poder configurarlo aquí.</p>
                            </div>
                        ) : (
                            <div className="branch-settings-list">
                                {businesses.map((business) => (
                                    <BusinessSettingsCard key={business.id} business={business} businessTypes={businessTypes} />
                                ))}
                            </div>
                        )
                    ) : branches.length === 0 ? (
                        <div className="provider-placeholder">
                            <span className="empty-mark"><Icon name="store" size={34} /></span>
                            <h2>Aún no tienes sucursales</h2>
                            <p>Registra una sucursal para poder configurarla aquí.</p>
                        </div>
                    ) : (
                        <div className="branch-settings-list">
                            {branches.map((branch) => (
                                <BranchSettingsCard key={branch.id} branch={branch} ordersEnabled={ordersEnabled} />
                            ))}
                        </div>
                    )}
                </main>
            </AppLayout>
        </>
    );
}

function BusinessSettingsCard({ business, businessTypes }: { business: Business; businessTypes: BusinessType[] }) {
    const { data, setData, post, processing, errors, recentlySuccessful } = useForm<{
        nombre: string;
        descripcion: string;
        id_tipo_negocio: string;
        logo: File | null;
    }>({
        nombre: business.nombre,
        descripcion: business.descripcion ?? '',
        id_tipo_negocio: String(business.id_tipo_negocio),
        logo: null,
    });

    const [preview, setPreview] = useState<string | null>(null);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(`/dashboard/negocios/${business.id}`, { preserveScroll: true, forceFormData: true });
    };

    const pickLogo = async (file: File | null) => {
        const compressed = file ? await compressImage(file, 600) : null;
        setData('logo', compressed);
        setPreview(compressed ? URL.createObjectURL(compressed) : null);
    };

    return (
        <form className="branch-settings-card" onSubmit={submit}>
            <div className="branch-settings-heading">
                <div>
                    <h3>{business.nombre}</h3>
                </div>
                {recentlySuccessful ? <span className="operation-status" role="status">Guardado ✓</span> : null}
            </div>

            <div className="business-logo-row">
                <div className="business-logo-preview">
                    {preview || business.logo_url ? <img src={preview ?? business.logo_url ?? ''} alt={business.nombre} /> : <span>{business.nombre.slice(0, 1).toUpperCase()}</span>}
                </div>
                <label className="business-logo-upload">
                    Cambiar logo
                    <input type="file" accept="image/*" className="visually-hidden" onChange={(event) => void pickLogo(event.target.files?.[0] ?? null)} />
                </label>
                {errors.logo ? <small className="field-error">{errors.logo}</small> : null}
            </div>

            <div className="field-grid">
                <label className="field field-wide">
                    <span>Nombre</span>
                    <input value={data.nombre} onChange={(event) => setData('nombre', event.target.value)} />
                    {errors.nombre ? <small className="field-error">{errors.nombre}</small> : null}
                </label>
                <label className="field">
                    <span>Tipo de negocio</span>
                    <select value={data.id_tipo_negocio} onChange={(event) => setData('id_tipo_negocio', event.target.value)}>
                        {businessTypes.map((type) => <option key={type.id} value={type.id}>{type.nombre}</option>)}
                    </select>
                </label>
                <label className="field field-wide">
                    <span>Descripción</span>
                    <textarea rows={3} value={data.descripcion} onChange={(event) => setData('descripcion', event.target.value)} />
                </label>
            </div>

            <div className="form-actions">
                <button type="submit" className="button button-coral" disabled={processing}>{processing ? 'Guardando…' : 'Guardar cambios'}</button>
            </div>

            <MenuPhoto business={business} />
        </form>
    );
}

/** Foto del menú completo: alternativa a capturar producto por producto. */
function MenuPhoto({ business }: { business: Business }) {
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const upload = async (file: File | null) => {
        if (!file) {
            return;
        }

        setUploading(true);
        setError(null);
        router.post(
            `/dashboard/negocios/${business.id}/menu`,
            { menu: await compressImage(file, 1600, 0.82) },
            {
                preserveScroll: true,
                forceFormData: true,
                onError: (errors) => setError(errors.menu ?? 'No se pudo subir la foto.'),
                onFinish: () => setUploading(false),
            },
        );
    };

    return (
        <div className="menu-photo-settings">
            <p className="field-label">Foto del menú</p>
            <p className="provider-muted">Si no quieres capturar producto por producto, sube una foto de tu pizarrón o carta. Se muestra en tu ficha.</p>
            {business.menu_imagen_url ? <img src={business.menu_imagen_url} alt={`Menú de ${business.nombre}`} className="menu-photo-preview" /> : null}
            <div className="form-actions">
                <label className="button button-ghost">
                    {uploading ? 'Subiendo…' : business.menu_imagen_url ? 'Cambiar foto del menú' : 'Subir foto del menú'}
                    <input type="file" accept="image/*" className="visually-hidden" disabled={uploading} onChange={(event) => void upload(event.target.files?.[0] ?? null)} />
                </label>
                {business.menu_imagen_url ? (
                    <button type="button" className="button button-ghost reject-button" onClick={() => router.post(`/dashboard/negocios/${business.id}/menu/eliminar`, {}, { preserveScroll: true })}>
                        Quitar foto
                    </button>
                ) : null}
            </div>
            {error ? <small className="field-error">{error}</small> : null}
        </div>
    );
}

function BranchSettingsCard({ branch, ordersEnabled }: { branch: Branch; ordersEnabled: boolean }) {
    const { data, setData, post, processing, errors, recentlySuccessful } = useForm({
        telefono: branch.telefono ?? '',
        direccion: branch.direccion,
        codigo_postal: branch.codigo_postal ?? '',
        horario: branch.horario ?? '',
        horario_dias: (branch.horario_dias ?? {}) as WeekSchedule,
        latitud: branch.latitud,
        longitud: branch.longitud,
        acepta_pedidos: branch.acepta_pedidos,
        entrega_domicilio: branch.entrega_domicilio,
        acepta_devoluciones: branch.acepta_devoluciones,
        autoriza_pedidos_automaticamente: branch.autoriza_pedidos_automaticamente,
        acepta_pedidos_programados: branch.acepta_pedidos_programados,
        costo_envio: branch.costo_envio,
        pedido_minimo: branch.pedido_minimo,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(`/dashboard/sucursales/${branch.id}`, { preserveScroll: true });
    };

    return (
        <form className="branch-settings-card" onSubmit={submit}>
            <div className="branch-settings-heading">
                <div>
                    <h3>{branch.nombre}</h3>
                    <p>{branch.negocio} · {branch.direccion}</p>
                </div>
                {recentlySuccessful ? <span className="operation-status" role="status">Guardado ✓</span> : null}
            </div>

            <div className="field-grid">
                <label className="field">
                    <span>Teléfono</span>
                    <input type="tel" inputMode="tel" autoComplete="tel" value={data.telefono} onChange={(event) => setData('telefono', event.target.value)} placeholder="Ej. 2711234567" />
                    {errors.telefono ? <small className="field-error">{errors.telefono}</small> : null}
                </label>
                <label className="field">
                    <span>Código postal</span>
                    <input inputMode="numeric" autoComplete="postal-code" value={data.codigo_postal} onChange={(event) => setData('codigo_postal', event.target.value)} placeholder="Ej. 91697" maxLength={10} />
                    {errors.codigo_postal ? <small className="field-error">{errors.codigo_postal}</small> : null}
                </label>
                <label className="field field-wide">
                    <span>Dirección</span>
                    <input value={data.direccion} onChange={(event) => setData('direccion', event.target.value)} placeholder="Calle, número, colonia" />
                    {errors.direccion ? <small className="field-error">{errors.direccion}</small> : null}
                </label>
                <label className="field">
                    <span>Costo de envío</span>
                    <input type="number" inputMode="decimal" min="0" step="0.01" value={data.costo_envio} onChange={(event) => setData('costo_envio', event.target.value)} />
                    {errors.costo_envio ? <small className="field-error">{errors.costo_envio}</small> : null}
                </label>
                <label className="field">
                    <span>Compra mínima</span>
                    <input type="number" inputMode="decimal" min="0" step="0.01" value={data.pedido_minimo} onChange={(event) => setData('pedido_minimo', event.target.value)} />
                    {errors.pedido_minimo ? <small className="field-error">{errors.pedido_minimo}</small> : null}
                </label>
            </div>

            <ScheduleEditor value={data.horario_dias} onChange={(value) => setData('horario_dias', value)} error={errors.horario_dias ?? errors.horario} />
            {branch.horario && !branch.horario_dias ? (
                <p className="field-hint">Horario anterior: «{branch.horario}». Captúralo por día para mostrar «Abierto ahora» en tu ficha.</p>
            ) : null}

            <p className="field-label">Ubicación en el mapa</p>
            <BranchLocationPicker
                latitude={data.latitud}
                longitude={data.longitud}
                onChange={(latitude, longitude) => {
                    setData((current) => ({ ...current, latitud: latitude, longitud: longitude }));
                }}
            />
            {errors.latitud ? <small className="field-error">{errors.latitud}</small> : null}
            {errors.longitud ? <small className="field-error">{errors.longitud}</small> : null}

            <div className="toggle-list">
                <ToggleField label="Entrega a domicilio" checked={data.entrega_domicilio} onChange={(value) => setData('entrega_domicilio', value)} />
            </div>

            <fieldset className={`orders-module-settings ${ordersEnabled ? '' : 'is-locked'}`} disabled={!ordersEnabled}>
                <legend>Módulo de pedidos {ordersEnabled ? null : <span className="soon-badge">Próximamente</span>}</legend>
                {ordersEnabled ? null : <p className="provider-muted">Por ahora tus clientes te escriben por WhatsApp con su lista. Estas opciones se activan con el módulo de pedidos.</p>}
                <div className="toggle-list">
                    <ToggleField label="Acepta pedidos nuevos" checked={data.acepta_pedidos} onChange={(value) => setData('acepta_pedidos', value)} />
                    <ToggleField label="Acepta devoluciones" checked={data.acepta_devoluciones} onChange={(value) => setData('acepta_devoluciones', value)} />
                    <ToggleField label="Autoriza pedidos automáticamente" checked={data.autoriza_pedidos_automaticamente} onChange={(value) => setData('autoriza_pedidos_automaticamente', value)} />
                    <ToggleField label="Acepta pedidos programados" checked={data.acepta_pedidos_programados} onChange={(value) => setData('acepta_pedidos_programados', value)} />
                </div>
            </fieldset>

            <div className="form-actions">
                <button type="submit" className="button button-coral" disabled={processing}>{processing ? 'Guardando…' : 'Guardar cambios'}</button>
            </div>
        </form>
    );
}

function ToggleField({ label, checked, onChange }: { label: string; checked: boolean; onChange: (value: boolean) => void }) {
    return (
        <label className="toggle-row">
            <input type="checkbox" className="switch" checked={checked} onChange={(event) => onChange(event.target.checked)} />
            <span>{label}</span>
        </label>
    );
}
