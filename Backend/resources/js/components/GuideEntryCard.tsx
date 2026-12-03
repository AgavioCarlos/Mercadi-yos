import { Link } from '@inertiajs/react';
import { whatsappUrl } from '@/lib/whatsapp';
import type { GuideEntry } from '@/types/guide';

const typeLabels: Record<string, string> = {
    evento: 'Evento',
    oferta: 'Lo de hoy',
    tablon: 'Tablón comunitario',
    lugar: 'Lugar',
    ruta: 'Ruta',
    actividad: 'Actividad',
    hospedaje: 'Hospedaje',
    transporte: 'Transporte',
    fiesta: 'Fiestas y tradiciones',
    historia: 'Historia',
    personaje: 'Personaje local',
    gastronomia: 'Gastronomía',
};

function formatDate(value: string | null): string | null {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? null
        : date.toLocaleDateString('es-MX', { dateStyle: 'medium' });
}

export default function GuideEntryCard({ entry }: { entry: GuideEntry }) {
    const date = formatDate(entry.fecha_inicio);
    const contact = entry.whatsapp || entry.telefono;
    const contactUrl = contact
        ? whatsappUrl(
              contact,
              `Hola, vi "${entry.titulo}" en la guía de Mercadi-yos y quisiera más información.`,
          )
        : null;

    return (
        <article className="guide-entry-card">
            {entry.imagen_url ? (
                <img
                    src={entry.imagen_url}
                    alt=""
                    className="guide-entry-image"
                    loading="lazy"
                />
            ) : null}
            <span className="guide-entry-type">
                {typeLabels[entry.tipo] || entry.tipo}
            </span>
            <h3>
                <Link href={`/guia/${entry.slug}`}>{entry.titulo}</Link>
            </h3>
            {entry.resumen ? <p>{entry.resumen}</p> : null}
            <span className="guide-entry-meta">
                {date || entry.direccion || 'Información comunitaria'}
            </span>
            <div className="guide-entry-actions">
                <Link href={`/guia/${entry.slug}`} className="guide-entry-link">
                    Ver información ↗
                </Link>
                {contactUrl ? (
                    <a
                        href={contactUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="whatsapp-button"
                    >
                        Contactar por WhatsApp
                    </a>
                ) : null}
            </div>
        </article>
    );
}
