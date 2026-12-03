INSERT INTO sistem_negocios (nombre, id_tipo_negocio, descripcion, slug, logo_url, estatus)
SELECT
    'Mercadi-yos Demo',
    id_tipo_negocio,
    'Negocio de prueba para validar el catálogo local.',
    'mercadiyos-demo',
    NULL,
    'A'
FROM catalo_tipos_negocio
WHERE nombre = 'Comida'
ON CONFLICT (slug) DO UPDATE SET
    descripcion = EXCLUDED.descripcion,
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
