import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/components/layout/AppLayout';
import { whatsappUrl } from '@/lib/whatsapp';
import type { GuideEntry } from '@/types/guide';

export default function GuideEntryShow({ entry }: { entry: GuideEntry }) {
    const contact = entry.whatsapp || entry.telefono;
    const contactUrl = contact
        ? whatsappUrl(
              contact,
              `Hola, vi "${entry.titulo}" en la guía de Mercadiyos y quisiera más información.`,
          )
        : null;
    const mapLocation =
        entry.latitud !== null &&
        entry.latitud !== undefined &&
        entry.longitud !== null &&
        entry.longitud !== undefined
            ? `${entry.latitud},${entry.longitud}`
            : entry.direccion;
    const date = entry.fecha_inicio
        ? new Date(entry.fecha_inicio).toLocaleDateString('es-MX', {
              dateStyle: 'long',
          })
        : null;

    return (
        <>
            <Head title={entry.titulo} />
            <AppLayout className="market-shell guide-page" backHref="/" backLabel="Volver" title={entry.titulo}>
                <main className="guide-detail">
                    <Link href="/" className="guide-back-link">
                        ← Inicio
                    </Link>
                    {entry.imagen_url ? (
                        <img
                            src={entry.imagen_url}
                            alt=""
                            className="guide-detail-image"
                        />
                    ) : null}
                    <p className="eyebrow">{entry.tipo}</p>
                    <h1>{entry.titulo}</h1>
                    {entry.resumen ? (
                        <p className="guide-page-intro">{entry.resumen}</p>
                    ) : null}
                    <div className="guide-detail-meta">
                        {date ? <span>{date}</span> : null}
                        {entry.direccion ? (
                            <span>{entry.direccion}</span>
                        ) : null}
                        {entry.verificado_en ? (
                            <span>Información revisada</span>
                        ) : null}
                    </div>
                    {entry.contenido ? (
                        <div className="guide-detail-content">
                            {entry.contenido}
                        </div>
                    ) : null}
                    {entry.fuente ? (
                        <p className="guide-source">Fuente: {entry.fuente}</p>
                    ) : null}
                    <div className="guide-detail-actions">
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
                        {entry.telefono ? (
                            <a
                                href={`tel:${entry.telefono}`}
                                className="button button-dark"
                            >
                                Llamar
                            </a>
                        ) : null}
                        {mapLocation ? (
                            <a
                                href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(mapLocation)}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="button button-dark"
                            >
                                Cómo llegar
                            </a>
                        ) : null}
                        {entry.fuente_url ? (
                            <a
                                href={entry.fuente_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="guide-entry-link"
                            >
                                Consultar fuente ↗
                            </a>
                        ) : null}
                    </div>
                </main>
                <footer className="footer">
                    <span>Mercadiyos</span>
                    <span>Una guía de la comunidad.</span>
                </footer>
            </AppLayout>
        </>
    );
}
