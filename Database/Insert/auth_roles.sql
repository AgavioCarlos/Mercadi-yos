INSERT INTO auth_roles (codigo, nombre, descripcion, estatus)
VALUES
    ('CLIENTE', 'Cliente', 'Descubre negocios y realiza pedidos.', 'A'),
    ('PROVEEDOR', 'Proveedor', 'Administra negocios, sucursales y pedidos.', 'A'),
    ('EDITOR', 'Editor de guía', 'Administra el contenido y modera aportaciones comunitarias.', 'A'),
    ('ADMIN', 'Administrador', 'Administra negocios, eventos y el tablón comunitario.', 'A')
ON CONFLICT (codigo) DO UPDATE SET
    nombre = EXCLUDED.nombre,
    descripcion = EXCLUDED.descripcion,
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
