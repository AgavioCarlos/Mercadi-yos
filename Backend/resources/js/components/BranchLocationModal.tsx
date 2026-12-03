import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useRef } from 'react';
import { COMMUNITY_BOUNDS } from '../lib/community-bounds';
import { directionsUrl } from '../lib/maps';
import Icon from './ui/Icon';
import Sheet from './ui/Sheet';

export type LocationTarget = {
    nombre: string;
    sucursal: string | null;
    direccion: string | null;
    horario?: string | null;
    latitud: number | null;
    longitud: number | null;
};

type BranchLocationModalProps = {
    target: LocationTarget | null;
    onClose: () => void;
};

const markerIcon = L.divIcon({
    className: 'community-pin',
    html: '<span></span>',
    iconSize: [22, 22],
    iconAnchor: [11, 11],
});

/**
 * Hoja de solo lectura que muestra la ubicación real de una sucursal (sin
 * el recuadro punteado de la geocerca, a diferencia del selector de
 * coordenadas del panel de proveedor). Incluye acceso directo a «Cómo llegar».
 */
export default function BranchLocationModal({
    target,
    onClose,
}: BranchLocationModalProps) {
    const mapElement = useRef<HTMLDivElement>(null);

    const hasCoordinates =
        target !== null && target.latitud !== null && target.longitud !== null;

    useEffect(() => {
        if (!hasCoordinates || !target || !mapElement.current) {
            return;
        }

        const position: L.LatLngTuple = [
            target.latitud as number,
            target.longitud as number,
        ];
        const map = L.map(mapElement.current, {
            maxBounds: COMMUNITY_BOUNDS,
            maxBoundsViscosity: 1,
            scrollWheelZoom: false,
        }).setView(position, 17);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 19,
        }).addTo(map);

        L.marker(position, { icon: markerIcon }).addTo(map);

        // La hoja se anima al abrir: recalcula el tamaño cuando termina.
        const timer = window.setTimeout(() => map.invalidateSize(), 260);

        return () => {
            window.clearTimeout(timer);
            map.remove();
        };
    }, [hasCoordinates, target]);

    const directions = target
        ? directionsUrl(target.latitud, target.longitud, target.direccion)
        : null;

    return (
        <Sheet
            open={target !== null}
            onClose={onClose}
            eyebrow="Ubicación"
            title={target ? target.sucursal || target.nombre : ''}
            footer={
                directions ? (
                    <a
                        href={directions}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="button button-dark"
                    >
                        <Icon name="route" size={18} /> Cómo llegar
                    </a>
                ) : null
            }
        >
            {target ? (
                <div className="location-sheet">
                    {hasCoordinates ? (
                        <div className="location-modal-map-frame">
                            <div
                                ref={mapElement}
                                className="location-modal-map"
                                role="img"
                                aria-label={`Mapa de ubicación de ${target.sucursal || target.nombre}`}
                            />
                        </div>
                    ) : (
                        <p className="location-modal-empty">
                            {target.direccion
                                ? 'Ubicación en mapa no disponible para esta sucursal.'
                                : 'Esta sucursal aún no tiene dirección asignada.'}
                        </p>
                    )}
                    {target.direccion ? (
                        <p className="location-detail">
                            <Icon name="pin" size={18} />
                            <span>{target.direccion}</span>
                        </p>
                    ) : null}
                    {target.horario ? (
                        <p className="location-detail">
                            <Icon name="clock" size={18} />
                            <span>{target.horario}</span>
                        </p>
                    ) : null}
                </div>
            ) : null}
        </Sheet>
    );
}
