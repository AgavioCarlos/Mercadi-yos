import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import AppLayout from '../../../components/layout/AppLayout';

type Option = { id: number; nombre: string; business_id?: number; max_productos?: number; productos_usados?: number };
type ProductData = { business_id: string; branch_id: string; category_id: string; name: string; description: string; code: string; price: string };
type Props = { businesses: Option[]; branches: Option[]; categories: Option[] };

export default function CreateProduct({ businesses, branches, categories }: Props) {
    const { data, setData, post, processing, errors } = useForm<ProductData>({
        business_id: businesses[0] ? String(businesses[0].id) : '',
        branch_id: '', category_id: '', name: '', description: '', code: '', price: '',
    });
    const availableBranches = branches.filter(branch => String(branch.business_id) === data.business_id);
    const availableCategories = categories.filter(category => String(category.business_id) === data.business_id);
    const selectedBusiness = businesses.find(business => String(business.id) === data.business_id);
    const atLimit = Boolean(selectedBusiness && (selectedBusiness.productos_usados ?? 0) >= (selectedBusiness.max_productos ?? Infinity));
    const submit = (event: FormEvent<HTMLFormElement>) => {
 event.preventDefault(); post('/dashboard/productos');
};

    return <>
        <Head title="Crear producto" />
        <AppLayout variant="provider" className="provider-shell" backHref="/dashboard/productos" backLabel="Volver a productos" title="Nuevo producto">
            <main className="product-create-layout">
                <aside className="product-create-intro"><p className="eyebrow">Catálogo</p><h1>Un producto, una buena razón para volver.</h1><p>Publica lo que ofreces, define su precio y elige dónde estará disponible.</p><div className="intro-note"><span>01</span><strong>Publicación rápida</strong><small>El producto queda activo al guardarlo.</small></div></aside>
                <section className="form-panel product-form-panel"><div className="form-heading"><p className="eyebrow">Nuevo producto</p><h2>Agregar al catálogo</h2><p>Los campos marcados con * son obligatorios.</p></div>
                    {selectedBusiness?.max_productos ? (
                        <p className={`plan-limit-note ${atLimit ? 'is-full' : ''}`} role="status">
                            {atLimit
                                ? `Llegaste a ${selectedBusiness.max_productos} productos, el límite de tu catálogo. Retira alguno desde la lista de productos para agregar otro.`
                                : `Llevas ${selectedBusiness.productos_usados} de ${selectedBusiness.max_productos} productos en tu catálogo.`}
                        </p>
                    ) : null}
                    <form onSubmit={submit}>
                        <div className="form-section"><div className="section-number">01</div><div className="form-section-content"><h3>Ubicación del producto</h3><div className="field-grid">
                            <Field label="Negocio *" error={errors.business_id}><select value={data.business_id} onChange={event => setData('business_id', event.target.value)}><option value="">Selecciona un negocio</option>{businesses.map(business => <option key={business.id} value={business.id}>{business.nombre}</option>)}</select></Field>
                            <Field label="Sucursal *" error={errors.branch_id}><select value={data.branch_id} onChange={event => setData('branch_id', event.target.value)}><option value="">Selecciona una sucursal</option>{availableBranches.map(branch => <option key={branch.id} value={branch.id}>{branch.nombre}</option>)}</select></Field>
                            <Field wide label="Categoría"><select value={data.category_id} onChange={event => setData('category_id', event.target.value)}><option value="">Sin categoría</option>{availableCategories.map(category => <option key={category.id} value={category.id}>{category.nombre}</option>)}</select></Field>
                        </div></div></div>
                        <div className="form-section"><div className="section-number">02</div><div className="form-section-content"><h3>Información del producto</h3><div className="field-grid">
                            <Field wide label="Nombre del producto *" error={errors.name}><input value={data.name} onChange={event => setData('name', event.target.value)} placeholder="Ej. Tacos de cecina" /></Field>
                            <Field label="Código / SKU *" error={errors.code}><input autoCapitalize="characters" value={data.code} onChange={event => setData('code', event.target.value)} placeholder="PROD-001" /></Field>
                            <Field label="Precio *" error={errors.price}><input type="number" inputMode="decimal" min="0" step="0.01" value={data.price} onChange={event => setData('price', event.target.value)} placeholder="0.00" /></Field>
                            <Field wide label="Descripción"><textarea rows={4} value={data.description} onChange={event => setData('description', event.target.value)} placeholder="Describe ingredientes, tamaño o presentación" /></Field>
                        </div></div></div>
                        <div className="form-actions"><Link href="/dashboard/productos" className="cancel-link">Cancelar</Link><button type="submit" className="button button-coral" disabled={processing || atLimit}>{processing ? 'Publicando…' : 'Publicar producto'}</button></div>
                    </form>
                </section>
            </main>
        </AppLayout>
    </>;
}

function Field({ label, error, wide, children }: { label: string; error?: string; wide?: boolean; children: ReactNode }) {
 return <label className={wide ? 'field field-wide' : 'field'}><span>{label}</span>{children}{error ? <small className="field-error">{error}</small> : null}</label>; 
}
