import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import AppLayout from '../../components/layout/AppLayout';

type ClientFormData = { name: string; last_name: string; email: string; phone: string; password: string; password_confirmation: string };

export default function RegisterClient() {
    const { data, setData, post, processing, errors } = useForm<ClientFormData>({ name: '', last_name: '', email: '', phone: '', password: '', password_confirmation: '' });
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/registro/cliente', {
            preserveScroll: true,
            preserveState: true,
        });
    };

    return (
        <>
            <Head title="Crear cuenta de cliente" />
            <AppLayout variant="focus" className="form-shell" backHref="/registro" backLabel="Elegir tipo de cuenta" title="Cuenta de cliente">
                <main className="single-form-layout">
                    <div className="form-intro">
                        <p className="eyebrow">Cuenta cliente</p>
                        <h1>Tu comunidad, a un clic.</h1>
                        <p>Regístrate para descubrir negocios locales y pedir tus favoritos.</p>
                    </div>
                    <section className="form-panel">
                        <div className="form-heading">
                            <p className="eyebrow">Nuevo cliente</p>
                            <h2>Crear mi cuenta</h2>
                            <p>Los campos marcados con * son obligatorios.</p>
                        </div>
                        {Object.keys(errors).length > 0 ? (
                            <div className="auth-error form-alert" role="alert">
                                Por favor revisa los errores señalados en el formulario.
                            </div>
                        ) : null}
                        <form onSubmit={submit}>
                            <div className="client-fields">
                                <Field label="Nombre *" error={errors.name}>
                                    <input autoComplete="given-name" enterKeyHint="next" value={data.name} onChange={e => setData('name', e.target.value)} />
                                </Field>
                                <Field label="Apellido" error={errors.last_name}>
                                    <input autoComplete="family-name" enterKeyHint="next" value={data.last_name} onChange={e => setData('last_name', e.target.value)} />
                                </Field>
                                <Field label="Correo *" error={errors.email}>
                                    <input type="email" inputMode="email" autoComplete="email" autoCapitalize="none" spellCheck={false} enterKeyHint="next" value={data.email} onChange={e => setData('email', e.target.value)} />
                                </Field>
                                <Field label="Teléfono" error={errors.phone}>
                                    <input type="tel" inputMode="tel" autoComplete="tel" enterKeyHint="next" value={data.phone} onChange={e => setData('phone', e.target.value)} />
                                </Field>
                                <Field label="Contraseña *" error={errors.password}>
                                    <input type="password" autoComplete="new-password" enterKeyHint="next" value={data.password} onChange={e => setData('password', e.target.value)} />
                                </Field>
                                <Field label="Confirmar contraseña *" error={errors.password_confirmation}>
                                    <input type="password" autoComplete="new-password" enterKeyHint="done" value={data.password_confirmation} onChange={e => setData('password_confirmation', e.target.value)} />
                                </Field>
                            </div>
                            <div className="form-actions">
                                <Link href="/" className="cancel-link">Cancelar</Link>
                                <button type="submit" className="button button-coral" disabled={processing}>
                                    {processing ? 'Creando cuenta...' : 'Crear cuenta  →'}
                                </button>
                            </div>
                        </form>
                    </section>
                </main>
            </AppLayout>
        </>
    );
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
 return <label className="field"><span>{label}</span>{children}{error ? <small className="field-error">{error}</small> : null}</label>; 
}
