import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../components/layout/AppLayout';

type PaginationLink = { url: string | null; label: string; active: boolean };
type Paginator<T> = { data: T[]; links: PaginationLink[]; total: number };
type Business = {
    id: number;
    nombre: string;
    slug: string;
    tipo: string;
    estatus: string;
    fecha_creacion: string;
};
type EventEntry = {
    id: number;
    titulo: string;
    slug: string | null;
    estado: string;
    fecha_inicio: string | null;
    fecha_fin: string | null;
    fecha_creacion: string;
};

type Props = {
    businesses: Paginator<Business>;
    events: Paginator<EventEntry>;
    pendingSubmissions: number;
};

export default function AdminDashboard({
    businesses,
    events,
    pendingSubmissions,
}: Props) {
    return (
        <>
            <Head title="Administración" />
            <AppLayout
                className="market-shell guide-page"
                title="Administración"
                headerAside={
                    <Link href="/editor" className="app-header-link">
                        Tablón comunitario
                    </Link>
                }
            >
                <main className="guide-page-main guide-editor">
                    <p className="eyebrow">Panel de control</p>
                    <h1>Administración</h1>
                    <p className="guide-page-intro">
                        Consulta los negocios y eventos publicados, y revisa las
                        propuestas de la comunidad.
                    </p>

                    <section className="admin-moderation-callout">
                        <div>
                            <p className="eyebrow">Tablón comunitario</p>
                            <h2>
                                {pendingSubmissions}{' '}
                                {pendingSubmissions === 1
                                    ? 'propuesta pendiente'
                                    : 'propuestas pendientes'}
                            </h2>
                        </div>
                        <Link href="/editor" className="button button-coral">
                            Revisar y autorizar
                        </Link>
                    </section>

                    <section className="admin-section">
                        <div className="guide-editor-heading">
                            <h2>Negocios</h2>
                            <span>{businesses.total} en el sistema</span>
                        </div>
                        {businesses.data.length ? (
                            <>
                                <div className="guide-editor-list">
                                    {businesses.data.map((business) => (
                                        <article
                                            key={business.id}
                                            className="guide-editor-row"
                                        >
                                            <div>
                                                <span
                                                    className={`guide-status ${business.estatus === 'A' ? 'guide-status-publicado' : 'guide-status-borrador'}`}
                                                >
                                                    {business.estatus === 'A'
                                                        ? 'Activo'
                                                        : 'Inactivo'}
                                                </span>
                                                <h3>{business.nombre}</h3>
                                                <p>
                                                    {business.tipo} · /negocios/
                                                    {business.slug}
                                                </p>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                                <Pagination links={businesses.links} />
                            </>
                        ) : (
                            <p className="guide-empty">
                                Aún no hay negocios registrados.
                            </p>
                        )}
                    </section>

                    <section className="admin-section">
                        <div className="guide-editor-heading">
                            <h2>Eventos</h2>
                            <span>{events.total} en el sistema</span>
                        </div>
                        {events.data.length ? (
                            <>
                                <div className="guide-editor-list">
                                    {events.data.map((entry) => (
                                        <article
                                            key={entry.id}
                                            className="guide-editor-row"
                                        >
                                            <div>
                                                <span
                                                    className={`guide-status guide-status-${entry.estado}`}
                                                >
                                                    {entry.estado}
                                                </span>
                                                <h3>{entry.titulo}</h3>
                                                <p>
                                                    {entry.fecha_inicio
                                                        ? new Date(
                                                              entry.fecha_inicio,
                                                          ).toLocaleDateString(
                                                              'es-MX',
                                                              {
                                                                  dateStyle:
                                                                      'medium',
                                                              },
                                                          )
                                                        : 'Sin fecha definida'}
                                                    {entry.fecha_fin
                                                        ? ` – ${new Date(entry.fecha_fin).toLocaleDateString('es-MX', { dateStyle: 'medium' })}`
                                                        : ''}
                                                </p>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                                <Pagination links={events.links} />
                            </>
                        ) : (
                            <p className="guide-empty">
                                Aún no hay eventos registrados.
                            </p>
                        )}
                    </section>
                </main>
            </AppLayout>
        </>
    );
}

function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav className="admin-pagination" aria-label="Paginación">
            {links.map((link, index) =>
                link.url ? (
                    <Link
                        key={`${link.label}-${index}`}
                        href={link.url}
                        preserveScroll
                        className={link.active ? 'is-active' : ''}
                        aria-current={link.active ? 'page' : undefined}
                    >
                        {link.label.replace(/&laquo;|&raquo;/g, '')}
                    </Link>
                ) : (
                    <span key={`${link.label}-${index}`} aria-disabled="true">
                        {link.label.replace(/&laquo;|&raquo;/g, '')}
                    </span>
                ),
            )}
        </nav>
    );
}
