import { Head } from '@inertiajs/react';
import AppLayout from '../../components/layout/AppLayout';

type Section = { eyebrow: string; title: string; description: string; empty: string };
type Props = { section: Section };

export default function ProviderSection({ section }: Props) {
    return (
        <>
            <Head title={section.title} />
            <AppLayout variant="provider" className="provider-shell" backHref="/dashboard" backLabel="Volver al panel" title={section.title}>
                <main className="provider-section-page">
                    <p className="eyebrow">{section.eyebrow}</p>
                    <h1>{section.title}</h1>
                    <p className="provider-page-description">{section.description}</p>
                    <div className="provider-placeholder">
                        <span className="empty-mark">+</span>
                        <h2>{section.empty}</h2>
                        <p>Esta sección está lista para comenzar las pruebas.</p>
                    </div>
                </main>
            </AppLayout>
        </>
    );
}
