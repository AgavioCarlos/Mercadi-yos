/**
 * Registra en las estadísticas del negocio el uso de un botón de contacto.
 * No guarda datos del visitante; si falla, no interrumpe la acción.
 */
export type InteractionType = 'whatsapp' | 'llamada' | 'mapa' | 'compartir' | 'lista';

export function trackInteraction(slug: string, tipo: InteractionType): void {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    void fetch(`/negocios/${encodeURIComponent(slug)}/interaccion`, {
        method: 'POST',
        keepalive: true,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({ tipo }),
    }).catch(() => undefined);
}
