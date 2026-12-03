import L from 'leaflet';

/**
 * Geocerca de la comunidad "Plan de Arroyos, Veracruz".
 *
 * Límite geográfico único usado por el mapa de ubicación de sucursales
 * (BranchLocationModal) y por el selector de coordenadas del panel de
 * proveedor (BranchLocationPicker), para que ambos queden restringidos a la
 * misma zona.
 *
 * Si cambia, debe mantenerse sincronizado con `GEOFENCE_BOUNDS` en
 * `app/Http/Controllers/Provider/BusinessSettingsController.php`, que valida las coordenadas
 * guardadas del lado del servidor.
 */
export const COMMUNITY_BOUNDS = L.latLngBounds(
    [19.879, -97.131],
    [19.907, -97.088],
);
