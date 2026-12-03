import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import AppLayout from '../../components/layout/AppLayout';

type BusinessType = { id: number; nombre: string };
type Branch = { name: string; address: string; postal_code: string; schedule: string; latitude: string; longitude: string };
type FormData = {
    account: { name: string; last_name: string; email: string; phone: string; password: string; password_confirmation: string };
    business: { name: string; type_id: string; description: string; logo_url: string };
    branches: Branch[];
};
type Props = { businessTypes: BusinessType[] };

const newBranch = (): Branch => ({ name: '', address: '', postal_code: '', schedule: '', latitude: '', longitude: '' });

export default function RegisterBusiness({ businessTypes }: Props) {
    const { data, setData, post, processing, errors } = useForm<FormData>({
        account: { name: '', last_name: '', email: '', phone: '', password: '', password_confirmation: '' },
        business: { name: '', type_id: '', description: '', logo_url: '' },
        branches: [newBranch()],
    });
    const updateAccount = (key: keyof FormData['account'], value: string) => setData('account', { ...data.account, [key]: value });
    const updateBusiness = (key: keyof FormData['business'], value: string) => setData('business', { ...data.business, [key]: value });
    const updateBranch = (index: number, key: keyof Branch, value: string) => setData('branches', data.branches.map((branch, current) => current === index ? { ...branch, [key]: value } : branch));
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/registro/proveedor', {
            preserveScroll: true,
            preserveState: true,
        });
    };

    return <>
        <Head title="Registrar negocio" />
        <AppLayout variant="focus" className="form-shell" backHref="/registro" backLabel="Elegir tipo de cuenta" title="Registro de proveedor" headerAside={<span className="form-step hide-mobile">Registro de proveedor</span>}>
            <main className="form-layout">
                <aside className="form-intro"><p className="eyebrow">Bienvenido a la comunidad</p><h1>Abre la puerta de tu negocio.</h1><p>Registra tu cuenta, negocio y todas las sucursales que quieras mostrar a tu comunidad.</p><div className="intro-note"><span>01</span><strong>Un solo registro</strong><small>Tu cuenta y tu negocio quedan vinculados.</small></div></aside>
                <section className="form-panel"><div className="form-heading"><p className="eyebrow">Nuevo proveedor</p><h2>Hagámoslo visible</h2><p>Los campos marcados con * son obligatorios.</p></div>
                    {Object.keys(errors).length > 0 ? (
                        <div className="auth-error form-alert" role="alert">
                            Por favor revisa los errores señalados en el formulario.
                        </div>
                    ) : null}
                    <form onSubmit={submit}>
                        <FormSection number="01" title="Tu cuenta"><div className="field-grid">
                            <Field label="Nombre *" error={errors['account.name']}><input autoComplete="given-name" value={data.account.name} onChange={e => updateAccount('name', e.target.value)} /></Field>
                            <Field label="Apellido" error={errors['account.last_name']}><input autoComplete="family-name" value={data.account.last_name} onChange={e => updateAccount('last_name', e.target.value)} /></Field>
                            <Field label="Correo *" error={errors['account.email']}><input type="email" inputMode="email" autoComplete="email" autoCapitalize="none" spellCheck={false} value={data.account.email} onChange={e => updateAccount('email', e.target.value)} /></Field>
                            <Field label="Teléfono" error={errors['account.phone']}><input type="tel" inputMode="tel" autoComplete="tel" value={data.account.phone} onChange={e => updateAccount('phone', e.target.value)} /></Field>
                            <Field label="Contraseña *" error={errors['account.password']}><input type="password" autoComplete="new-password" value={data.account.password} onChange={e => updateAccount('password', e.target.value)} /></Field>
                            <Field label="Confirmar contraseña *" error={errors['account.password_confirmation']}><input type="password" autoComplete="new-password" value={data.account.password_confirmation} onChange={e => updateAccount('password_confirmation', e.target.value)} /></Field>
                        </div></FormSection>
                        <FormSection number="02" title="Tu negocio"><div className="field-grid">
                            <Field label="Nombre del negocio *" error={errors['business.name']}><input value={data.business.name} onChange={e => updateBusiness('name', e.target.value)} placeholder="Ej. La Esquina de Ana" /></Field>
                            <Field label="Tipo de negocio *" error={errors['business.type_id']}><select value={data.business.type_id} onChange={e => updateBusiness('type_id', e.target.value)}><option value="">Selecciona una categoría</option>{businessTypes.map(type => <option key={type.id} value={type.id}>{type.nombre}</option>)}</select></Field>
                            <Field wide label="Descripción" error={errors['business.description']}><textarea rows={3} value={data.business.description} onChange={e => updateBusiness('description', e.target.value)} placeholder="Qué hace especial a tu negocio" /></Field>
                            <Field wide label="URL del logo" error={errors['business.logo_url']}><input type="url" inputMode="url" autoCapitalize="none" spellCheck={false} value={data.business.logo_url} onChange={e => updateBusiness('logo_url', e.target.value)} placeholder="https://..." /></Field>
                        </div></FormSection>
                        <div className="form-section"><div className="section-number">03</div><div className="form-section-content"><div className="branch-title"><div><h3>Sucursales</h3><p>Agrega una o varias ubicaciones.</p></div><button type="button" className="add-branch" onClick={() => setData('branches', [...data.branches, newBranch()])}>+ Agregar sucursal</button></div>
                            {errors.branches ? <small className="field-error field-error-block">{errors.branches}</small> : null}
                            {data.branches.map((branch, index) => <div className="branch-form" key={index}><div className="branch-form-heading"><strong>Sucursal {index + 1}</strong>{data.branches.length > 1 ? <button type="button" className="remove-branch" onClick={() => setData('branches', data.branches.filter((_, current) => current !== index))}>Quitar</button> : null}</div><div className="field-grid">
                                <Field wide label="Nombre de la sucursal *" error={errors[`branches.${index}.name`]}><input value={branch.name} onChange={e => updateBranch(index, 'name', e.target.value)} placeholder="Ej. Sucursal Centro" /></Field>
                                <Field wide label="Dirección *" error={errors[`branches.${index}.address`]}><input value={branch.address} onChange={e => updateBranch(index, 'address', e.target.value)} placeholder="Calle, número, colonia" /></Field>
                                <Field label="Código postal" error={errors[`branches.${index}.postal_code`]}><input inputMode="numeric" autoComplete="postal-code" maxLength={5} value={branch.postal_code} onChange={e => updateBranch(index, 'postal_code', e.target.value)} /></Field><Field label="Horario" error={errors[`branches.${index}.schedule`]}><input value={branch.schedule} onChange={e => updateBranch(index, 'schedule', e.target.value)} placeholder="Lun - Sáb, 9:00 - 18:00" /></Field>
                            </div></div>)}
                        </div></div>
                        <div className="form-actions"><Link href="/home" className="cancel-link">Cancelar</Link><button type="submit" className="button button-coral" disabled={processing}>{processing ? 'Guardando...' : 'Crear cuenta y publicar  →'}</button></div>
                    </form>
                </section>
            </main>
        </AppLayout>
    </>;
}

function FormSection({ number, title, children }: { number: string; title: string; children: ReactNode }) {
 return <div className="form-section"><div className="section-number">{number}</div><div className="form-section-content"><h3>{title}</h3>{children}</div></div>; 
}
function Field({ label, error, wide, children }: { label: string; error?: string; wide?: boolean; children: ReactNode }) {
 return <label className={wide ? 'field field-wide' : 'field'}><span>{label}</span>{children}{error ? <small className="field-error">{error}</small> : null}</label>; 
}
