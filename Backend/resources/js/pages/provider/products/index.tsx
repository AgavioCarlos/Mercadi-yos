import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../../components/layout/AppLayout';
import Icon from '../../../components/ui/Icon';
import Sheet from '../../../components/ui/Sheet';
import Skeleton from '../../../components/ui/Skeleton';
import { compressImage } from '../../../lib/image';
import { toast } from '../../../lib/toast';

type Product = { id: number; nombre: string; descripcion: string | null; codigo: string | null; negocio_id: number; negocio: string; categoria: string | null; imagen: string | null; agotado: boolean; oculto_por_plan: boolean };
type Business = { id: number; nombre: string; plan: 'gratis' | 'catalogo' | 'pedidos'; max_productos: number; max_imagenes_producto: number; productos_usados: number };
type Props = { products: Product[]; businesses: Business[] };

type Category = { id: number; nombre: string };
type Branch = { id: number; nombre: string; precio: string | null; disponible: boolean | null };
type Image = { id: number; url: string; orden: number };
type ProductDetail = { id: number; id_negocio: number; id_categoria: number | null; nombre: string; descripcion: string | null; codigo: string | null };

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function apiGet<T>(url: string): Promise<T> {
    const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

    if (! res.ok) {
throw new Error('request failed');
}

    return res.json();
}

async function apiPost<T>(url: string, body: FormData | Record<string, unknown>): Promise<T> {
    const isForm = body instanceof FormData;
    const res = await fetch(url, {
        method: 'POST',
        headers: isForm ? { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' } : { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: isForm ? body : JSON.stringify(body),
    });

    if (! res.ok) {
        const data = await res.json().catch(() => ({}));

        throw Object.assign(new Error('request failed'), { data });
    }

    return res.json();
}

export default function Products({ products, businesses }: Props) {
    const [selectedNegocio, setSelectedNegocio] = useState<number | null>(null);
    const [openProductId, setOpenProductId] = useState<number | null>(null);

    const filtered = selectedNegocio === null ? products : products.filter((product) => product.negocio_id === selectedNegocio);
    const [soldOut, setSoldOut] = useState<Record<number, boolean>>({});
    const visibleBusinesses = selectedNegocio === null ? businesses : businesses.filter((business) => business.id === selectedNegocio);

    const toggleSoldOut = (product: Product) => {
        const next = !(soldOut[product.id] ?? product.agotado);
        setSoldOut((prev) => ({ ...prev, [product.id]: next }));

        apiPost<{ agotado: boolean }>(`/dashboard/productos/${product.id}/agotado`, { agotado: next })
            .then((data) => {
                setSoldOut((prev) => ({ ...prev, [product.id]: data.agotado }));
                toast.success(data.agotado ? `${product.nombre}: agotado por hoy.` : `${product.nombre} disponible de nuevo.`);
            })
            .catch(() => {
                setSoldOut((prev) => ({ ...prev, [product.id]: !next }));
                toast.error('No se pudo actualizar el producto.');
            });
    };

    return (
        <>
            <Head title="Productos" />
            <AppLayout variant="provider" className="provider-shell">
                <main className="provider-section-page products-page">
                    <div className="products-page-heading"><div><p className="eyebrow">Catálogo del proveedor</p><h1>Productos</h1><p className="provider-page-description">Consulta y administra los productos publicados en tus negocios.</p></div><Link href="/dashboard/productos/crear" className="button button-coral products-create-button"><Icon name="plus" size={18} /> Crear producto</Link></div>

                    <div className="plan-usage-list">
                        {visibleBusinesses.map((business) => {
                            const usage = Math.min(100, Math.round((business.productos_usados / Math.max(1, business.max_productos)) * 100));

                            return (
                                <div key={business.id} className="plan-usage">
                                    <div className="plan-usage-label">
                                        <span>{business.nombre} · {business.plan === 'gratis' ? 'Catálogo básico' : 'Catálogo completo'}</span>
                                        <strong>{business.productos_usados} de {business.max_productos} productos</strong>
                                    </div>
                                    <div className="plan-usage-bar" role="progressbar" aria-valuemin={0} aria-valuemax={business.max_productos} aria-valuenow={business.productos_usados} aria-label={`Productos de ${business.nombre}`}>
                                        <span style={{ width: `${usage}%` }} className={usage >= 100 ? 'is-full' : ''} />
                                    </div>
                                    {business.plan === 'gratis' ? <small className="provider-muted">Incluye {business.max_imagenes_producto === 1 ? '1 foto' : `${business.max_imagenes_producto} fotos`} por producto. También puedes subir una foto de tu menú en «Mi negocio».</small> : null}
                                </div>
                            );
                        })}
                    </div>

                    {businesses.length > 1 ? (
                        <div className="filter-row" aria-label="Filtrar por negocio">
                            <button type="button" aria-pressed={selectedNegocio === null} className={`filter-chip ${selectedNegocio === null ? 'active' : ''}`} onClick={() => setSelectedNegocio(null)}>Todos</button>
                            {businesses.map((business) => (
                                <button type="button" key={business.id} aria-pressed={selectedNegocio === business.id} className={`filter-chip ${selectedNegocio === business.id ? 'active' : ''}`} onClick={() => setSelectedNegocio(business.id)}>{business.nombre}</button>
                            ))}
                        </div>
                    ) : null}

                    {filtered.length === 0 ? (
                        <div className="provider-placeholder"><span className="empty-mark"><Icon name="box" size={34} /></span><h2>Aún no tienes productos</h2><p>Comienza agregando el primer producto a tu catálogo.</p><Link href="/dashboard/productos/crear" className="button button-coral product-empty-action">Crear producto →</Link></div>
                    ) : (
                        <div className="products-table-wrap">
                            <table className="products-table">
                                <thead><tr><th><span className="visually-hidden">Imagen</span></th><th>Producto</th><th>Código</th><th>Categoría</th><th>Negocio</th><th>Hoy</th><th><span className="visually-hidden">Abrir</span></th></tr></thead>
                                <tbody>
                                    {filtered.map((product) => (
                                        <tr key={product.id} className="products-table-row" onClick={() => setOpenProductId(product.id)}>
                                            <td className="products-cell-thumb">{product.imagen ? <img src={product.imagen} alt="" className="products-table-thumb" loading="lazy" /> : <span className="products-table-thumb products-table-thumb-empty" aria-hidden="true">—</span>}</td>
                                            <td className="products-cell-name"><button type="button" className="products-row-button" onClick={(event) => {
 event.stopPropagation(); setOpenProductId(product.id); 
}}><strong>{product.nombre}</strong></button><small>{product.descripcion || 'Sin descripción'}</small></td>
                                            <td className="products-cell-meta" data-label="Código">{product.codigo || 'Sin código'}</td>
                                            <td className="products-cell-meta" data-label="Categoría">{product.categoria || 'Sin categoría'}</td>
                                            <td className="products-cell-meta" data-label="Negocio">{product.negocio}{product.oculto_por_plan ? <small className="field-hint"> · Oculto por plan</small> : null}</td>
                                            <td className="products-cell-meta" data-label="Hoy" onClick={(event) => event.stopPropagation()}>
                                                <label className="toggle-row toggle-row--compact">
                                                    <input type="checkbox" className="switch" checked={!(soldOut[product.id] ?? product.agotado)} onChange={() => toggleSoldOut(product)} />
                                                    <span>{(soldOut[product.id] ?? product.agotado) ? 'Agotado' : 'Disponible'}</span>
                                                </label>
                                            </td>
                                            <td className="products-cell-chevron" aria-hidden="true"><Icon name="chevron" size={18} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </main>
            </AppLayout>

            {openProductId ? <ProductModal productId={openProductId} onClose={() => setOpenProductId(null)} /> : null}
        </>
    );
}

function ProductModal({ productId, onClose }: { productId: number; onClose: () => void }) {
    const [loading, setLoading] = useState(true);
    const [product, setProduct] = useState<ProductDetail | null>(null);
    const [categories, setCategories] = useState<Category[]>([]);
    const [branches, setBranches] = useState<Branch[]>([]);
    const [images, setImages] = useState<Image[]>([]);
    const [saving, setSaving] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [loadError, setLoadError] = useState<string | null>(null);
    const [imageError, setImageError] = useState<string | null>(null);
    const [maxImages, setMaxImages] = useState(1);

    useEffect(() => {
        let active = true;
        apiGet<{ product: ProductDetail; maxImages: number; categories: Category[]; branches: Branch[]; images: Image[] }>(`/dashboard/productos/${productId}/detalle`)
            .then((data) => {
                if (! active) {
return;
}

                setProduct(data.product);
                setMaxImages(data.maxImages ?? 1);
                setCategories(data.categories);
                setBranches(data.branches.map((branch) => ({ ...branch, precio: branch.precio ?? '0', disponible: branch.disponible ?? false })));
                setImages(data.images);
                setLoading(false);
            })
            .catch(() => {
                if (! active) {
return;
}

                setLoadError('No se pudo cargar el producto. Revisa tu conexión e inténtalo de nuevo.');
                setLoading(false);
            });

        return () => {
            active = false;
        };
    }, [productId]);

    const updateBranch = (id: number, key: 'precio' | 'disponible', value: string | boolean) => {
        setBranches((prev) => prev.map((branch) => (branch.id === id ? { ...branch, [key]: value } : branch)));
    };

    const save = () => {
        if (! product) {
return;
}

        setSaving(true);
        setErrors({});

        apiPost(`/dashboard/productos/${productId}`, {
            nombre: product.nombre,
            descripcion: product.descripcion,
            codigo: product.codigo,
            id_categoria: product.id_categoria,
            branches: branches.map((branch) => ({ id: branch.id, precio: branch.precio, disponible: branch.disponible })),
        })
            .then(() => {
                toast.success('Producto actualizado.');
                router.reload({ only: ['products'] });
            })
            .catch((error) => {
                setErrors(error.data?.errors ?? {});
                toast.error('No se pudo guardar. Revisa los campos marcados.');
            })
            .finally(() => setSaving(false));
    };

    const uploadImages = (files: FileList | null) => {
        if (! files || files.length === 0) {
return;
}

        const slots = Math.max(0, maxImages - images.length);

        if (slots === 0) {
            setImageError(maxImages === 1 ? 'Este producto ya tiene su foto. Elimínala para subir otra.' : `Este producto ya tiene ${maxImages} fotos.`);

            return;
        }

        setUploading(true);
        setImageError(null);

        // Se suben en orden para respetar el límite de fotos del plan.
        const upload = async () => {
            const uploaded: Image[] = [];

            for (const file of Array.from(files).slice(0, slots)) {
                const formData = new FormData();
                formData.append('imagen', await compressImage(file));
                const result = await apiPost<{ image: Image }>(`/dashboard/productos/${productId}/imagenes`, formData);
                uploaded.push(result.image);
            }

            return uploaded;
        };

        upload()
            .then((results) => setImages((prev) => [...prev, ...results]))
            .catch((error) => {
                const message = error.data?.errors?.imagen?.[0] ?? error.data?.message ?? 'No se pudo subir la imagen. Verifica el formato y el tamaño del archivo.';
                setImageError(message);
            })
            .finally(() => setUploading(false));
    };

    const retire = () => {
        if (! product || ! window.confirm(`¿Retirar «${product.nombre}» del catálogo? Dejará de mostrarse a los clientes.`)) {
            return;
        }

        setSaving(true);
        apiPost(`/dashboard/productos/${productId}/retirar`, {})
            .then(() => {
                toast.success('Producto retirado del catálogo.');
                onClose();
                router.reload({ only: ['products', 'businesses'] });
            })
            .catch(() => toast.error('No se pudo retirar el producto.'))
            .finally(() => setSaving(false));
    };

    const removeImage = (imageId: number) => {
        apiPost(`/dashboard/productos/${productId}/imagenes/${imageId}/eliminar`, {})
            .then(() => {
                setImages((prev) => prev.filter((image) => image.id !== imageId));
            })
            .catch(() => toast.error('No se pudo eliminar la imagen.'));
    };

    return (
        <Sheet
            open
            onClose={onClose}
            eyebrow="Producto"
            title={product?.nombre || 'Editar producto'}
            size="lg"
            footer={
                <>
                    <button type="button" className="button button-ghost reject-button" disabled={saving || loading || ! product} onClick={retire}>Retirar del catálogo</button>
                    <button type="button" className="button button-ghost" onClick={onClose}>Cerrar</button>
                    <button type="button" className="button button-coral" disabled={saving || loading || ! product} onClick={save}>{saving ? 'Guardando…' : 'Guardar cambios'}</button>
                </>
            }
        >
            {loadError ? (
                <p className="auth-error">{loadError}</p>
            ) : loading || ! product ? (
                <Skeleton lines={6} />
            ) : (
                <>
                    <div className="field-grid">
                        <label className="field field-wide">
                            <span>Nombre</span>
                            <input value={product.nombre} onChange={(event) => setProduct({ ...product, nombre: event.target.value })} />
                            {errors.nombre ? <small className="field-error">{errors.nombre}</small> : null}
                        </label>
                        <label className="field">
                            <span>Código</span>
                            <input value={product.codigo ?? ''} autoCapitalize="characters" onChange={(event) => setProduct({ ...product, codigo: event.target.value })} />
                            {errors.codigo ? <small className="field-error">{errors.codigo}</small> : null}
                        </label>
                        <label className="field">
                            <span>Categoría</span>
                            <select value={product.id_categoria ?? ''} onChange={(event) => setProduct({ ...product, id_categoria: event.target.value ? Number(event.target.value) : null })}>
                                <option value="">Sin categoría</option>
                                {categories.map((category) => <option key={category.id} value={category.id}>{category.nombre}</option>)}
                            </select>
                        </label>
                        <label className="field field-wide">
                            <span>Descripción</span>
                            <textarea rows={3} value={product.descripcion ?? ''} onChange={(event) => setProduct({ ...product, descripcion: event.target.value })} />
                        </label>
                    </div>

                    <p className="modal-subheading">Precio y disponibilidad por sucursal</p>
                    <div className="branch-price-list">
                        {branches.map((branch) => (
                            <div key={branch.id} className="branch-price-row">
                                <span>{branch.nombre}</span>
                                <label className="price-input">
                                    <span aria-hidden="true">$</span>
                                    <input type="number" inputMode="decimal" min="0" step="0.01" aria-label={`Precio en ${branch.nombre}`} value={branch.precio ?? ''} onChange={(event) => updateBranch(branch.id, 'precio', event.target.value)} />
                                </label>
                                <label className="toggle-row"><input type="checkbox" className="switch" checked={!! branch.disponible} onChange={(event) => updateBranch(branch.id, 'disponible', event.target.checked)} /><span>Disponible</span></label>
                            </div>
                        ))}
                    </div>

                    <p className="modal-subheading">Fotos ({images.length} de {maxImages}, se muestran en el menú del cliente)</p>
                    <div className="product-image-list">
                        {images.map((image) => (
                            <div key={image.id} className="product-image-item">
                                <img src={image.url} alt="" />
                                <button type="button" onClick={() => removeImage(image.id)} aria-label="Eliminar imagen"><Icon name="close" size={16} /></button>
                            </div>
                        ))}
                        {images.length < maxImages ? (
                            <label className="product-image-upload">
                                {uploading ? 'Subiendo…' : <><Icon name="image" size={20} /> Agregar</>}
                                <input type="file" accept="image/*" multiple={maxImages - images.length > 1} className="visually-hidden" onChange={(event) => uploadImages(event.target.files)} disabled={uploading} />
                            </label>
                        ) : null}
                    </div>
                    {imageError ? <small className="field-error">{imageError}</small> : null}
                </>
            )}
        </Sheet>
    );
}
