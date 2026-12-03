import { Head } from '@inertiajs/react';
import QRCode from 'qrcode';
import { useEffect, useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import Icon from '../../components/ui/Icon';

type Props = {
    business: { id: number; nombre: string; slug: string; logo_url: string | null; tipo: string };
    publicUrl: string;
};

/** Cartel para el mostrador: QR a la ficha pública, listo para imprimir. */
export default function Poster({ business, publicUrl }: Props) {
    const [qr, setQr] = useState<string | null>(null);

    useEffect(() => {
        QRCode.toDataURL(publicUrl, { width: 720, margin: 1, errorCorrectionLevel: 'M', color: { dark: '#1d2a24', light: '#ffffff' } })
            .then(setQr)
            .catch(() => setQr(null));
    }, [publicUrl]);

    return (
        <>
            <Head title={`Cartel · ${business.nombre}`} />
            <AppLayout variant="provider" className="provider-shell poster-shell" backHref="/dashboard" backLabel="Volver al panel" title="Cartel con QR">
                <main className="poster-page">
                    <div className="poster-toolbar no-print">
                        <div>
                            <p className="eyebrow">Para tu mostrador</p>
                            <h1>Cartel con QR</h1>
                            <p className="provider-page-description">Imprímelo y pégalo donde tus clientes lo vean. Al escanearlo abren tu ficha con tu catálogo, horario y WhatsApp.</p>
                        </div>
                        <div className="form-actions">
                            {qr ? (
                                <a href={qr} download={`qr-${business.slug}.png`} className="button button-ghost">
                                    <Icon name="download" size={18} /> Descargar QR
                                </a>
                            ) : null}
                            <button type="button" className="button button-coral" onClick={() => window.print()}>
                                Imprimir cartel
                            </button>
                        </div>
                    </div>

                    <article className="poster-sheet" aria-label="Vista previa del cartel">
                        <header>
                            {business.logo_url ? <img src={business.logo_url} alt="" className="poster-logo" /> : null}
                            <p className="poster-kicker">{business.tipo}</p>
                            <h2>{business.nombre}</h2>
                        </header>
                        <div className="poster-qr">
                            {qr ? <img src={qr} alt={`Código QR que abre ${publicUrl}`} /> : <span className="provider-muted">Generando código…</span>}
                        </div>
                        <p className="poster-cta">Escanea y mira nuestro catálogo, horario y contacto</p>
                        <p className="poster-url">{publicUrl.replace(/^https?:\/\//, '')}</p>
                        <footer>
                            <img src="/logo-transparente.png" alt="" />
                            <span>Encuéntranos en <strong>Mercadi-yos</strong>, la guía de tu pueblo</span>
                        </footer>
                    </article>
                </main>
            </AppLayout>
        </>
    );
}
