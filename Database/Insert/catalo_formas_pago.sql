INSERT INTO catalo_formas_pago (clave, nombre, estatus)
VALUES
    ('EFECTIVO', 'Efectivo', 'A'),
    ('TRANSFERENCIA', 'Transferencia bancaria', 'A')
ON CONFLICT (clave) DO UPDATE SET
    nombre = EXCLUDED.nombre,
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
