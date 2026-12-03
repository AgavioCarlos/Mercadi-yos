import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../components/layout/AppLayout';
import Icon from '../../components/ui/Icon';

export default function Register() {
    return <>
        <Head title="Crear cuenta" />
        <AppLayout variant="focus" className="auth-shell" backHref="/login" backLabel="Iniciar sesión" title="Crear cuenta">
            <main className="role-layout"><div><p className="eyebrow">Da el siguiente paso</p><h1>¿Cómo quieres participar?</h1><p className="role-intro">Elige el tipo de cuenta que necesitas. Puedes empezar en menos de cinco minutos.</p></div><div className="role-grid">
                <Link href="/registro/cliente" className="role-card role-client"><span className="role-number">01</span><span className="role-icon"><Icon name="bag" size={30} /></span><h2>Quiero comprar</h2><p>Descubre negocios de tu comunidad y encuentra tus favoritos.</p><span className="role-action">Crear cuenta de cliente ↗</span></Link>
                <Link href="/registro/proveedor" className="role-card role-provider"><span className="role-number">02</span><span className="role-icon"><Icon name="store" size={30} /></span><h2>Tengo un negocio</h2><p>Publica tu negocio, sucursales y llega a nuevos clientes.</p><span className="role-action">Registrar mi negocio ↗</span></Link>
            </div></main>
        </AppLayout>
    </>;
}
