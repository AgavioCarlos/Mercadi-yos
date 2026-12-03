/**
 * Enlace universal de «Cómo llegar» (abre Google Maps o la app de mapas del
 * teléfono). Usa coordenadas si existen; si no, la dirección como texto.
 */
export function directionsUrl(
    latitude: number | null | undefined,
    longitude: number | null | undefined,
    address?: string | null,
): string | null {
    if (latitude != null && longitude != null) {
        return `https://www.google.com/maps/dir/?api=1&destination=${latitude},${longitude}`;
    }

    if (address && address.trim()) {
        return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(address.trim())}`;
    }

    return null;
}

/** Enlace tel: limpio (solo dígitos y +). */
export function phoneUrl(phone: string | null | undefined): string | null {
    const digits = (phone ?? '').replace(/[^\d+]/g, '');

    return digits.length >= 7 ? `tel:${digits}` : null;
}
