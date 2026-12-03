import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/components/layout/AppLayout';

type Entry = {
    id: number;
    tipo: string;
    titulo: string;
    resumen: string | null;
    contenido: string | null;
    imagen_url: string | null;
    direccion: string | null;
    telefono: string | null;
    whatsapp: string | null;
    latitud: string | number | null;
    longitud: string | number | null;
    fecha_inicio: string | null;
    fecha_fin: string | null;
    vence_en: string | null;
    fuente: string | null;
    fuente_url: string | null;
    estado: string;
    verificado_en: string | null;
};

type ContentForm = {
    tipo: string;
    titulo: string;
    resumen: string;
    contenido: string;
    imagen_url: string;
    direccion: string;
    telefono: string;
    whatsapp: string;
    latitud: string;
    longitud: string;
    fecha_inicio: string;
    fecha_fin: string;
    vence_en: string;
    fuente: string;
    fuente_url: string;
    publicar: boolean;
    verificar: boolean;
};

const types = [
    ['evento', 'Evento'],
    ['oferta', 'Oferta de hoy'],
    ['lugar', 'Lugar común'],
    ['ruta', 'Ruta'],
    ['actividad', 'Actividad'],
    ['hospedaje', 'Hospedaje'],
    ['transporte', 'Transporte'],
    ['fiesta', 'Fiesta o tradición'],
    ['historia', 'Historia'],
    ['personaje', 'Personaje local'],
    ['gastronomia', 'Gastronomía local'],
    ['tablon', 'Tablón comunitario'],
];

function inputDate(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Date(date.getTime() - date.getTimezoneOffset() * 60_000)
        .toISOString()
        .slice(0, 16);
}

export default function GuideEditorForm({ entry }: { entry: Entry | null }) {
    const form = useForm<ContentForm>({
        tipo: entry?.tipo ?? 'evento',
        titulo: entry?.titulo ?? '',
        resumen: entry?.resumen ?? '',
        contenido: entry?.contenido ?? '',
        imagen_url: entry?.imagen_url ?? '',
        direccion: entry?.direccion ?? '',
        telefono: entry?.telefono ?? '',
        whatsapp: entry?.whatsapp ?? '',
        latitud: entry?.latitud?.toString() ?? '',
        longitud: entry?.longitud?.toString() ?? '',
        fecha_inicio: inputDate(entry?.fecha_inicio),
        fecha_fin: inputDate(entry?.fecha_fin),
        vence_en: inputDate(entry?.vence_en),
        fuente: entry?.fuente ?? '',
        fuente_url: entry?.fuente_url ?? '',
        publicar: entry?.estado === 'publicado',
        verificar: Boolean(entry?.verificado_en),
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            fecha_inicio: toIsoDate(data.fecha_inicio),
            fecha_fin: toIsoDate(data.fecha_fin),
            vence_en: toIsoDate(data.vence_en),
        }));
        form.post(
            entry ? `/editor/contenidos/${entry.id}` : '/editor/contenidos',
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={entry ? 'Editar contenido' : 'Crear contenido'} />
            <AppLayout className="market-shell guide-page" backHref="/editor" backLabel="Volver al editor" title={entry ? 'Editar contenido' : 'Crear contenido'}>
                <main className="guide-page-main">
                    <Link href="/editor" className="guide-back-link">
                        ← Administración editorial
                    </Link>
                    <p className="eyebrow">Edición local</p>
                    <h1>{entry ? 'Editar contenido' : 'Crear contenido'}</h1>
                    <form className="guide-editor-form" onSubmit={submit}>
                        <div className="guide-form-grid">
                            <label className="field">
                                <span>Sección *</span>
                                <select
                                    value={form.data.tipo}
                                    onChange={(event) =>
                                        form.setData('tipo', event.target.value)
                                    }
                                >
                                    {types.map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                                {form.errors.tipo ? (
                                    <small className="field-error">
                                        {form.errors.tipo}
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
                                <span>Resumen</span>
                                <textarea
                                    rows={2}
                                    value={form.data.resumen}
                                    onChange={(event) =>
                                        form.setData(
                                            'resumen',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={320}
                                />
                                {form.errors.resumen ? (
                                    <small className="field-error">
                                        {form.errors.resumen}
                                    </small>
                                ) : null}
                            </label>
                            <label className="field field-wide">
                                <span>Contenido</span>
                                <textarea
                                    rows={7}
                                    value={form.data.contenido}
                                    onChange={(event) =>
                                        form.setData(
                                            'contenido',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={10000}
                                />
                                {form.errors.contenido ? (
                                    <small className="field-error">
                                        {form.errors.contenido}
                                    </small>
                                ) : null}
                            </label>
                            <label className="field field-wide">
                                <span>URL de imagen</span>
                                <input
                                    type="url"
                                    value={form.data.imagen_url}
                                    onChange={(event) =>
                                        form.setData(
                                            'imagen_url',
                                            event.target.value,
                                        )
                                    }
                                />
                                {form.errors.imagen_url ? (
                                    <small className="field-error">
                                        {form.errors.imagen_url}
                                    </small>
                                ) : null}
                            </label>
                            <label className="field">
                                <span>Dirección o lugar</span>
                                <input
                                    value={form.data.direccion}
                                    onChange={(event) =>
                                        form.setData(
                                            'direccion',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={255}
                                />
                            </label>
                            <label className="field">
                                <span>Teléfono</span>
                                <input
                                    type="tel"
                                    value={form.data.telefono}
                                    onChange={(event) =>
                                        form.setData(
                                            'telefono',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={30}
                                />
                            </label>
                            <label className="field">
                                <span>WhatsApp</span>
                                <input
                                    type="tel"
                                    value={form.data.whatsapp}
                                    onChange={(event) =>
                                        form.setData(
                                            'whatsapp',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={30}
                                />
                            </label>
                            <label className="field">
                                <span>Latitud</span>
                                <input
                                    type="number"
                                    step="any"
                                    min="-90"
                                    max="90"
                                    value={form.data.latitud}
                                    onChange={(event) =>
                                        form.setData(
                                            'latitud',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <label className="field">
                                <span>Longitud</span>
                                <input
                                    type="number"
                                    step="any"
                                    min="-180"
                                    max="180"
                                    value={form.data.longitud}
                                    onChange={(event) =>
                                        form.setData(
                                            'longitud',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <label className="field">
                                <span>Fecha de inicio</span>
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
                                <span>Fecha de fin</span>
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
                                <span>Vigencia hasta</span>
                                <input
                                    type="datetime-local"
                                    value={form.data.vence_en}
                                    onChange={(event) =>
                                        form.setData(
                                            'vence_en',
                                            event.target.value,
                                        )
                                    }
                                />
                                {form.errors.vence_en ? (
                                    <small className="field-error">
                                        {form.errors.vence_en}
                                    </small>
                                ) : null}
                            </label>
                            <label className="field">
                                <span>Fuente</span>
                                <input
                                    value={form.data.fuente}
                                    onChange={(event) =>
                                        form.setData(
                                            'fuente',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={255}
                                />
                            </label>
                            <label className="field field-wide">
                                <span>URL de la fuente</span>
                                <input
                                    type="url"
                                    value={form.data.fuente_url}
                                    onChange={(event) =>
                                        form.setData(
                                            'fuente_url',
                                            event.target.value,
                                        )
                                    }
                                />
                                {form.errors.fuente_url ? (
                                    <small className="field-error">
                                        {form.errors.fuente_url}
                                    </small>
                                ) : null}
                            </label>
                        </div>
                        <label className="guide-consent">
                            <input
                                type="checkbox"
                                checked={form.data.publicar}
                                onChange={(event) =>
                                    form.setData(
                                        'publicar',
                                        event.target.checked,
                                    )
                                }
                            />
                            <span>Publicar este contenido</span>
                        </label>
                        <label className="guide-consent">
                            <input
                                type="checkbox"
                                checked={form.data.verificar}
                                onChange={(event) =>
                                    form.setData(
                                        'verificar',
                                        event.target.checked,
                                    )
                                }
                            />
                            <span>
                                Marcar como revisado por el equipo editorial
                            </span>
                        </label>
                        <div className="form-actions">
                            <Link href="/editor" className="cancel-link">
                                Cancelar
                            </Link>
                            <button
                                type="submit"
                                className="button button-coral"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Guardando...'
                                    : 'Guardar contenido'}
                            </button>
                        </div>
                    </form>
                </main>
                <footer className="footer">
                    <span>Mercadi-yos</span>
                    <span>Administración editorial.</span>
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
