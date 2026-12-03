import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

type BusinessType = {
    id: number;
    nombre: string;
};

type Props = {
    businessTypes: BusinessType[];
};

type FormData = {
    business: {
        name: string;
        type_id: string;
        description: string;
        logo_url: string;
    };
    branch: {
        name: string;
        address: string;
        postal_code: string;
        latitude: string;
        longitude: string;
        schedule: string;
    };
};

export default function CreateBusiness({ businessTypes }: Props) {
    const { data, setData, post, processing, errors } = useForm<FormData>({
        business: { name: '', type_id: '', description: '', logo_url: '' },
        branch: { name: '', address: '', postal_code: '', latitude: '', longitude: '', schedule: '' },
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/negocios');
    };

    return (
        <>
            <Head title="Registrar negocio" />
            <div className="form-shell">
                <header className="topbar form-topbar">
                    <Link href="/" className="brand"><img src="/logo.png" alt="Mercadi-yos" className="brand-mark" /><span>Mercadi-yos</span></Link>
                    <Link href="/" className="back-link">← Volver al inicio</Link>
                </header>
                <main className="form-layout">
                    <aside className="form-intro">
                        <p className="eyebrow">Hazlo visible</p>
                        <h1>Tu negocio merece un lugar en la mesa.</h1>
                        <p>Registra tu negocio y su primera sucursal. En unos minutos, tu comunidad podrá encontrarte.</p>
                        <div className="intro-note"><span>01</span><strong>Negocio + sucursal</strong><small>Todo en un solo registro.</small></div>
                    </aside>
                    <section className="form-panel">
                        <div className="form-heading"><p className="eyebrow">Nuevo registro</p><h2>Cuéntanos sobre tu negocio</h2><p>Los campos marcados con * son obligatorios.</p></div>
                        <form onSubmit={submit}>
                            <div className="form-section"><div className="section-number">01</div><div className="form-section-content"><h3>Identidad del negocio</h3><div className="field-grid">
                                <Field label="Nombre del negocio *" error={errors['business.name']}><input value={data.business.name} onChange={(event) => setData('business', { ...data.business, name: event.target.value })} placeholder="Ej. La Esquina de Ana" /></Field>
                                <Field label="Tipo de negocio *" error={errors['business.type_id']}><select value={data.business.type_id} onChange={(event) => setData('business', { ...data.business, type_id: event.target.value })}><option value="">Selecciona una categoría</option>{businessTypes.map((type) => <option key={type.id} value={type.id}>{type.nombre}</option>)}</select></Field>
                                <Field wide label="Descripción" error={errors['business.description']}><textarea rows={3} value={data.business.description} onChange={(event) => setData('business', { ...data.business, description: event.target.value })} placeholder="Qué hace especial a tu negocio" /></Field>
                                <Field wide label="URL del logo" error={errors['business.logo_url']}><input type="url" value={data.business.logo_url} onChange={(event) => setData('business', { ...data.business, logo_url: event.target.value })} placeholder="https://..." /></Field>
                            </div></div></div>
                            <div className="form-section"><div className="section-number">02</div><div className="form-section-content"><h3>Primera sucursal</h3><div className="field-grid">
                                <Field wide label="Nombre de la sucursal *" error={errors['branch.name']}><input value={data.branch.name} onChange={(event) => setData('branch', { ...data.branch, name: event.target.value })} placeholder="Ej. Sucursal Centro" /></Field>
                                <Field wide label="Dirección *" error={errors['branch.address']}><input value={data.branch.address} onChange={(event) => setData('branch', { ...data.branch, address: event.target.value })} placeholder="Calle, número, colonia" /></Field>
                                <Field label="Código postal" error={errors['branch.postal_code']}><input value={data.branch.postal_code} onChange={(event) => setData('branch', { ...data.branch, postal_code: event.target.value })} placeholder="00000" /></Field>
                                <Field label="Horario" error={errors['branch.schedule']}><input value={data.branch.schedule} onChange={(event) => setData('branch', { ...data.branch, schedule: event.target.value })} placeholder="Lun - Sáb, 9:00 - 18:00" /></Field>
                                <Field label="Latitud" error={errors['branch.latitude']}><input type="number" step="any" value={data.branch.latitude} onChange={(event) => setData('branch', { ...data.branch, latitude: event.target.value })} placeholder="19.4326" /></Field>
                                <Field label="Longitud" error={errors['branch.longitude']}><input type="number" step="any" value={data.branch.longitude} onChange={(event) => setData('branch', { ...data.branch, longitude: event.target.value })} placeholder="-99.1332" /></Field>
                            </div></div></div>
                            <div className="form-actions"><Link href="/" className="cancel-link">Cancelar</Link><button type="submit" className="button button-coral" disabled={processing}>{processing ? 'Guardando...' : 'Publicar negocio  →'}</button></div>
                        </form>
                    </section>
                </main>
            </div>
        </>
    );
}

function Field({ label, error, wide, children }: { label: string; error?: string; wide?: boolean; children: ReactNode }) {
    return <label className={wide ? 'field field-wide' : 'field'}><span>{label}</span>{children}{error ? <small className="field-error">{error}</small> : null}</label>;
}
