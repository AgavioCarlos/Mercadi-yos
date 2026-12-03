import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '../../components/layout/AppLayout';

type LoginData = { login: string; password: string };

export default function Login() {
    const { data, setData, post, processing, errors } = useForm<LoginData>({ login: '', password: '' });
    const submit = (event: FormEvent<HTMLFormElement>) => {
 event.preventDefault(); post('/login');
};

    return <>
        <Head title="Iniciar sesión" />
        <AppLayout variant="focus" className="auth-shell" headerAside={<Link href="/" className="app-header-link">Explorar sin cuenta</Link>}>
            <main className="auth-layout">
                <section className="auth-art"><p className="eyebrow">Plan de Arroyos, Veracruz</p><h1>Lo bueno de aquí, <em>más cerca.</em></h1><p>Entra para descubrir negocios locales o gestionar el tuyo.</p><div className="auth-art-mark">M</div></section>
                <section className="auth-panel"><p className="eyebrow">Bienvenido de vuelta</p><h2>Inicia sesión</h2><p className="auth-subtitle">Usa tu usuario o correo y tu contraseña para continuar.</p><form onSubmit={submit}>
                    <label className="field"><span>Usuario o correo electrónico</span><input type="text" autoComplete="username" autoCapitalize="none" autoCorrect="off" spellCheck={false} enterKeyHint="next" value={data.login} onChange={e => setData('login', e.target.value)} />{errors.login ? <small className="field-error">{errors.login}</small> : null}</label>
                    <label className="field"><span>Contraseña</span><input type="password" autoComplete="current-password" enterKeyHint="go" value={data.password} onChange={e => setData('password', e.target.value)} />{errors.password ? <small className="field-error">{errors.password}</small> : null}</label>
                    <button type="submit" className="button button-coral auth-submit" disabled={processing}>{processing ? 'Entrando...' : 'Entrar  →'}</button>
                </form><div className="auth-register"><span>¿Aún no tienes cuenta?</span><Link href="/registro">Registrarme</Link></div></section>
            </main>
        </AppLayout>
    </>;
}
