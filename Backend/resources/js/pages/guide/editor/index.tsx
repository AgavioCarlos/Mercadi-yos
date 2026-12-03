import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/layout/AppLayout';

type GuideContent = {
    id: number;
    tipo: string;
    slug: string | null;
    titulo: string;
    estado: string;
    fecha_actualizacion: string | null;
    publicado_en: string | null;
};

type Submission = {
    id: number;
    categoria: string;
    titulo: string;
    contenido: string;
    ubicacion: string | null;
    fecha_inicio: string | null;
    fecha_fin: string | null;
    contacto_nombre: string | null;
    contacto_correo: string | null;
    contacto_telefono: string | null;
    fecha_creacion: string;
};

export default function GuideEditor({
    entries,
    submissions,
    isAdmin = false,
}: {
    entries: GuideContent[];
    submissions: Submission[];
    success?: string;
    isAdmin?: boolean;
}) {
    return (
        <>
            <Head title="Administrar la guía" />
            <AppLayout
                className="market-shell guide-page"
                backHref="/"
                backLabel="Inicio"
                title="Administrar la guía"
            >
                <main className="guide-page-main guide-editor">
                    <p className="eyebrow">Edición local</p>
                    <h1>Administrar la guía</h1>
                    <p className="guide-page-intro">
                        Publica información revisada y atiende las propuestas
                        comunitarias antes de que aparezcan en el tablón.
                    </p>
                    {isAdmin ? (
                        <Link
                            href="/admin"
                            className="button button-dark admin-return-link"
                        >
                            Volver al panel de administración
                        </Link>
                    ) : null}

                    <div className="guide-editor-heading">
                        <h2>Contenido</h2>
                        <Link
                            href="/editor/contenidos/crear"
                            className="button button-coral"
                        >
                            Crear contenido +
                        </Link>
                    </div>
                    {entries.length ? (
                        <div className="guide-editor-list">
                            {entries.map((entry) => (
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
                                            {entry.tipo}
                                            {entry.slug
                                                ? ` · /guia/${entry.slug}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Link
                                        href={`/editor/contenidos/${entry.id}/editar`}
                                        className="button button-dark"
                                    >
                                        Editar
                                    </Link>
                                </article>
                            ))}
                        </div>
                    ) : (
                        <p className="guide-empty">
                            Aún no hay contenido editorial. Crea una publicación
                            para iniciar la guía.
                        </p>
                    )}

                    <section className="guide-moderation">
                        <div className="guide-editor-heading">
                            <div>
                                <p className="eyebrow">
                                    Pendientes de revisión
                                </p>
                                <h2>Tablón comunitario</h2>
                            </div>
                            <span>
                                {submissions.length}{' '}
                                {submissions.length === 1 ? 'envío' : 'envíos'}
                            </span>
                        </div>
                        {submissions.length ? (
                            <div className="guide-editor-list">
                                {submissions.map((submission) => (
                                    <SubmissionCard
                                        key={submission.id}
                                        submission={submission}
                                    />
                                ))}
                            </div>
                        ) : (
                            <p className="guide-empty">
                                No hay propuestas pendientes.
                            </p>
                        )}
                    </section>
                </main>
                <footer className="footer">
                    <span>Mercadiyos</span>
                    <span>Administración editorial.</span>
                </footer>
            </AppLayout>
        </>
    );
}

function SubmissionCard({ submission }: { submission: Submission }) {
    const [note, setNote] = useState('');
    const [processing, setProcessing] = useState(false);

    const review = (action: 'aprobar' | 'rechazar') => {
        setProcessing(true);
        router.post(
            `/editor/envios/${submission.id}/${action}`,
            action === 'rechazar' ? { nota_revision: note } : {},
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <article className="guide-submission-card">
            <div>
                <span className="guide-entry-type">{submission.categoria}</span>
                <h3>{submission.titulo}</h3>
                <p>{submission.contenido}</p>
                {submission.ubicacion ? (
                    <span className="guide-entry-meta">
                        Lugar: {submission.ubicacion}
                    </span>
                ) : null}
                <div className="guide-private-contact">
                    <strong>Contacto privado:</strong>{' '}
                    {[
                        submission.contacto_nombre,
                        submission.contacto_correo,
                        submission.contacto_telefono,
                    ]
                        .filter(Boolean)
                        .join(' · ') || 'No proporcionado'}
                </div>
            </div>
            <div className="guide-review-actions">
                <button
                    type="button"
                    className="button button-coral"
                    disabled={processing}
                    onClick={() => review('aprobar')}
                >
                    Aprobar y publicar
                </button>
                <label className="field">
                    <span>Nota de rechazo</span>
                    <input
                        value={note}
                        onChange={(event) => setNote(event.target.value)}
                        maxLength={1000}
                    />
                </label>
                <button
                    type="button"
                    className="button button-dark"
                    disabled={processing || !note.trim()}
                    onClick={() => review('rechazar')}
                >
                    Rechazar
                </button>
            </div>
        </article>
    );
}
