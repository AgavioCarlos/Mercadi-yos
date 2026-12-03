import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import GuideEntryCard from '@/components/GuideEntryCard';
import AppLayout from '@/components/layout/AppLayout';
import type { GuideEntry } from '@/types/guide';

type BoardForm = {
    categoria: string;
    titulo: string;
    contenido: string;
    ubicacion: string;
    fecha_inicio: string;
    fecha_fin: string;
    contacto_nombre: string;
    contacto_correo: string;
    contacto_telefono: string;
    consentimiento: boolean;
};

export default function CommunityBoard({
    entries,
}: {
    entries: GuideEntry[];
    success?: string;
}) {
    const form = useForm<BoardForm>({
        categoria: 'aviso',
        titulo: '',
        contenido: '',
        ubicacion: '',
        fecha_inicio: '',
        fecha_fin: '',
        contacto_nombre: '',
        contacto_correo: '',
        contacto_telefono: '',
        consentimiento: false,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            fecha_inicio: toIsoDate(data.fecha_inicio),
            fecha_fin: toIsoDate(data.fecha_fin),
        }));
        form.post('/tablon', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title="Tablón comunitario" />
            <AppLayout className="market-shell guide-page" backHref="/" backLabel="Inicio" title="Tablón comunitario">
                <main className="guide-page-main">
                    <p className="eyebrow">Voces de la comunidad</p>
                    <h1>Tablón comunitario</h1>
                    <p className="guide-page-intro">
                        Avisos y convocatorias locales. Las propuestas se
                        revisan antes de aparecer publicadas.
                    </p>

                    <section className="guide-board-form">
                        <h2>Propón un aviso</h2>
                        <p>
                            Comparte solo información relacionada con la
                            comunidad. El equipo editor revisará el contenido
                            antes de publicarlo.
                        </p>
                        <form onSubmit={submit}>
                            <div className="guide-form-grid">
                                <label className="field">
                                    <span>Tipo de aviso</span>
                                    <select
                                        value={form.data.categoria}
                                        onChange={(event) =>
                                            form.setData(
                                                'categoria',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="aviso">
                                            Aviso comunitario
                                        </option>
                                        <option value="evento">
                                            Evento o fiesta
                                        </option>
                                        <option value="actividad">
                                            Actividad
                                        </option>
                                    </select>
                                    {form.errors.categoria ? (
                                        <small className="field-error">
                                            {form.errors.categoria}
                                        </small>
                                    ) : null}
                                </label>
                                <label className="field">
                                    <span>Título *</span>
                                    <input
                                        value={form.data.titulo}
                                        onChange={(event) =>
                                            form.setData(
                                                'titulo',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={180}
                                        required
                                    />
                                    {form.errors.titulo ? (
                                        <small className="field-error">
                                            {form.errors.titulo}
                                        </small>
                                    ) : null}
                                </label>
                                <label className="field field-wide">
                                    <span>Descripción *</span>
                                    <textarea
                                        rows={4}
                                        value={form.data.contenido}
                                        onChange={(event) =>
                                            form.setData(
                                                'contenido',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={5000}
                                        required
                                    />
                                    {form.errors.contenido ? (
                                        <small className="field-error">
                                            {form.errors.contenido}
                                        </small>
                                    ) : null}
                                </label>
                                <label className="field">
                                    <span>Lugar</span>
                                    <input
                                        value={form.data.ubicacion}
                                        onChange={(event) =>
                                            form.setData(
                                                'ubicacion',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={255}
                                    />
                                </label>
                                <label className="field">
                                    <span>Fecha y hora</span>
                                    <input
                                        type="datetime-local"
                                        value={form.data.fecha_inicio}
                                        onChange={(event) =>
                                            form.setData(
                                                'fecha_inicio',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    {form.errors.fecha_inicio ? (
                                        <small className="field-error">
                                            {form.errors.fecha_inicio}
                                        </small>
                                    ) : null}
                                </label>
                                <label className="field">
                                    <span>Vigente hasta</span>
                                    <input
                                        type="datetime-local"
                                        value={form.data.fecha_fin}
                                        onChange={(event) =>
                                            form.setData(
                                                'fecha_fin',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    {form.errors.fecha_fin ? (
                                        <small className="field-error">
                                            {form.errors.fecha_fin}
                                        </small>
                                    ) : null}
                                </label>
                                <label className="field">
                                    <span>Tu nombre (opcional)</span>
                                    <input
                                        value={form.data.contacto_nombre}
                                        onChange={(event) =>
                                            form.setData(
                                                'contacto_nombre',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={120}
                                    />
                                </label>
                                <label className="field">
                                    <span>Correo de contacto (opcional)</span>
                                    <input
                                        type="email"
                                        value={form.data.contacto_correo}
                                        onChange={(event) =>
                                            form.setData(
                                                'contacto_correo',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={190}
                                    />
                                    {form.errors.contacto_correo ? (
                                        <small className="field-error">
                                            {form.errors.contacto_correo}
                                        </small>
                                    ) : null}
                                </label>
                                <label className="field">
                                    <span>Teléfono de contacto (opcional)</span>
                                    <input
                                        type="tel"
                                        value={form.data.contacto_telefono}
                                        onChange={(event) =>
                                            form.setData(
                                                'contacto_telefono',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={30}
                                    />
                                </label>
                            </div>
                            <label className="guide-consent">
                                <input
                                    type="checkbox"
                                    checked={form.data.consentimiento}
                                    onChange={(event) =>
                                        form.setData(
                                            'consentimiento',
                                            event.target.checked,
                                        )
                                    }
                                    required
                                />
                                <span>
                                    Confirmo que la información es correcta y
                                    autorizo su revisión para una posible
                                    publicación en el tablón.
                                </span>
                            </label>
                            {form.errors.consentimiento ? (
                                <small className="field-error">
                                    {form.errors.consentimiento}
                                </small>
                            ) : null}
                            <p className="guide-privacy-note">
                                Los datos de contacto son privados y solo los
                                verá el equipo editor. No se mostrarán en el
                                tablón.
                            </p>
                            <button
                                type="submit"
                                className="button button-coral"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Enviando...'
                                    : 'Enviar para revisión →'}
                            </button>
                        </form>
                    </section>

                    <section className="guide-board-list">
                        <div className="section-heading">
                            <div>
                                <p className="eyebrow">
                                    Publicaciones vigentes
                                </p>
                                <h2>Avisos de la comunidad</h2>
                            </div>
                        </div>
                        {entries.length ? (
                            <div className="guide-entry-grid">
                                {entries.map((entry) => (
                                    <GuideEntryCard
                                        key={entry.id}
                                        entry={entry}
                                    />
                                ))}
                            </div>
                        ) : (
                            <p className="guide-empty">
                                Aún no hay avisos publicados. Las propuestas
                                aparecerán aquí después de ser revisadas.
                            </p>
                        )}
                    </section>
                </main>
                <footer className="footer">
                    <span>Mercadiyos</span>
                    <span>Una guía de la comunidad.</span>
                </footer>
            </AppLayout>
        </>
    );
}

function toIsoDate(value: string): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? value : date.toISOString();
}
