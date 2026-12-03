INSERT INTO catalo_tipos_negocio (nombre, estatus)
VALUES
    ('Comida', 'A'),
    ('Panadería', 'A'),
    ('Cafetería', 'A'),
    ('Servicios', 'A'),
    ('Comercio local', 'A')
ON CONFLICT (nombre) DO UPDATE SET
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
