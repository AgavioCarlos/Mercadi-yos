import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useRef } from 'react';
import { COMMUNITY_BOUNDS } from '../lib/community-bounds';

type BranchLocationPickerProps = {
    latitude: number | null;
    longitude: number | null;
    onChange: (latitude: number, longitude: number) => void;
};

const markerIcon = L.divIcon({
    className: 'community-pin branch-pin',
    html: '<span></span>',
    iconSize: [22, 22],
    iconAnchor: [11, 11],
});

/**
 * Selector de coordenadas para una sucursal, restringido a la geocerca de
 * "Plan de Arroyos" (ver `lib/community-bounds`). El proveedor toca o
 * arrastra el marcador dentro del límite marcado; las coordenadas resultantes
 * se reportan por `onChange` para guardarse en `latitud`/`longitud`.
 */
export default function BranchLocationPicker({
    latitude,
    longitude,
    onChange,
}: BranchLocationPickerProps) {
    const mapElement = useRef<HTMLDivElement>(null);
    const mapInstance = useRef<L.Map | null>(null);
    const marker = useRef<L.Marker | null>(null);
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;

    useEffect(() => {
        if (!mapElement.current || mapInstance.current) {
            return;
        }

        const map = L.map(mapElement.current, {
            maxBounds: COMMUNITY_BOUNDS,
            maxBoundsViscosity: 1,
            minZoom: 13,
        }).fitBounds(COMMUNITY_BOUNDS, { padding: [12, 12] });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 19,
        }).addTo(map);

        L.rectangle(COMMUNITY_BOUNDS, {
            className: 'community-boundary',
            color: '#e86e55',
            weight: 2,
            dashArray: '6 8',
            fillColor: '#e7bd59',
            fillOpacity: 0.06,
        }).addTo(map);

        const clampToBounds = (latlng: L.LatLng): L.LatLng => {
            if (COMMUNITY_BOUNDS.contains(latlng)) {
                return latlng;
            }

            return L.latLng(
                Math.min(
                    Math.max(latlng.lat, COMMUNITY_BOUNDS.getSouth()),
                    COMMUNITY_BOUNDS.getNorth(),
                ),
                Math.min(
                    Math.max(latlng.lng, COMMUNITY_BOUNDS.getWest()),
                    COMMUNITY_BOUNDS.getEast(),
                ),
            );
        };

        const reportPosition = (latlng: L.LatLng) => {
            onChangeRef.current(
                Number(latlng.lat.toFixed(6)),
                Number(latlng.lng.toFixed(6)),
            );
        };

        const ensureMarker = (latlng: L.LatLng) => {
            if (!marker.current) {
                marker.current = L.marker(latlng, {
                    icon: markerIcon,
                    draggable: true,
                }).addTo(map);
                marker.current.on('dragend', () => {
                    const position = marker.current?.getLatLng();

                    if (!position) {
                        return;
                    }

                    const clamped = clampToBounds(position);
                    marker.current?.setLatLng(clamped);
                    reportPosition(clamped);
                });
            } else {
                marker.current.setLatLng(latlng);
            }
        };

        map.on('click', (event: L.LeafletMouseEvent) => {
            const clamped = clampToBounds(event.latlng);
            ensureMarker(clamped);
            reportPosition(clamped);
        });

        if (latitude !== null && longitude !== null) {
            ensureMarker(L.latLng(latitude, longitude));
        }

        mapInstance.current = map;

        return () => {
            map.remove();
            mapInstance.current = null;
            marker.current = null;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return (
        <div className="branch-location-picker">
            <div className="branch-map-frame">
                <div
                    ref={mapElement}
                    className="branch-map"
                    aria-label="Selector de coordenadas dentro de Plan de Arroyos, Veracruz"
                />
            </div>
            <p className="branch-map-hint">
                Toca o arrastra el marcador dentro de Plan de Arroyos para
                ubicar la sucursal.
            </p>
            <p className="branch-map-coords">
                {latitude !== null && longitude !== null ? (
                    <>
                        Coordenadas guardadas:{' '}
                        <strong>
                            {latitude.toFixed(6)}, {longitude.toFixed(6)}
                        </strong>
                    </>
                ) : (
                    'Aún no hay coordenadas guardadas para esta sucursal.'
                )}
            </p>
        </div>
    );
}
