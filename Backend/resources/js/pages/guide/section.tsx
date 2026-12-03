import { Head, Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import GuideEntryCard from '@/components/GuideEntryCard';
import AppLayout from '@/components/layout/AppLayout';
import WeatherPanel from '@/components/WeatherPanel';
import type { GuideEntry, WeatherReport } from '@/types/guide';

type Props = {
    section: 'hoy' | 'visita' | 'cultura';
    title: string;
    description: string;
    entries: GuideEntry[];
    weather?: WeatherReport | null;
};

export default function GuideSection({
    section,
    title,
    description,
    entries,
    weather = null,
}: Props) {
    const [query, setQuery] = useState('');
    const filteredEntries = useMemo(() => {
        const normalizedQuery = query.trim().toLowerCase();

        if (!normalizedQuery) {
            return entries;
        }

        return entries.filter((entry) =>
            [
                entry.titulo,
                entry.resumen,
                entry.contenido,
                entry.direccion,
                entry.tipo,
            ]
                .filter(Boolean)
                .some((value) =>
                    value?.toLowerCase().includes(normalizedQuery),
                ),
        );
    }, [entries, query]);

    return (
        <>
            <Head title={title} />
            <AppLayout className="market-shell guide-page">
                <main className="guide-page-main">
                    <Link href="/" className="guide-back-link">
                        ← Inicio
                    </Link>
                    <p className="eyebrow">Guía de la comunidad</p>
                    <h1>{title}</h1>
                    <p className="guide-page-intro">{description}</p>
                    {section === 'hoy' && weather ? (
                        <WeatherPanel weather={weather} />
                    ) : null}
                    <div className="directory-search-bar guide-search">
                        <span
                            className="directory-search-icon"
                            aria-hidden="true"
                        >
                            ⌕
                        </span>
                        <input
                            type="search"
                            className="directory-search-input"
                            aria-label={`Buscar en ${title}`}
                            placeholder={`Buscar en ${title.toLowerCase()}...`}
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                        />
                    </div>

                    {filteredEntries.length > 0 ? (
                        <div className="guide-entry-grid">
                            {filteredEntries.map((entry) => (
                                <GuideEntryCard key={entry.id} entry={entry} />
                            ))}
                        </div>
                    ) : (
                        <div className="empty-state guide-empty-state">
                            <span className="empty-mark">⌕</span>
                            <h2>
                                {query
                                    ? 'Sin resultados'
                                    : 'Estamos reuniendo información'}
                            </h2>
                            <p>
                                {query
                                    ? 'Prueba con otros términos.'
                                    : 'Esta sección todavía no tiene contenido publicado. Comparte un aviso o vuelve pronto.'}
                            </p>
                            {!query ? (
                                <Link
                                    href="/tablon"
                                    className="button button-dark"
                                >
                                    Proponer información
                                </Link>
                            ) : null}
                        </div>
                    )}
                </main>
                <footer className="footer">
                    <span>Mercadiyos</span>
                    <span>Una guía de la comunidad.</span>
                </footer>
            </AppLayout>
        </>
    );
}
