INSERT INTO catalo_unidades_medida (clave, nombre, estatus)
VALUES
    ('PZA', 'Pieza', 'A'),
    ('KG', 'Kilogramo', 'A'),
    ('L', 'Litro', 'A')
ON CONFLICT (clave) DO UPDATE SET
    nombre = EXCLUDED.nombre,
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
