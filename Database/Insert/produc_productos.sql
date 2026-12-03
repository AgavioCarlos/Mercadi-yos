INSERT INTO produc_productos (id_negocio, id_categoria, nombre, descripcion, codigo, estatus)
SELECT
    negocios.id_negocio,
    categorias.id_categoria,
    datos.nombre,
    datos.descripcion,
    datos.codigo,
    'A'
FROM sistem_negocios negocios
JOIN produc_categorias categorias ON categorias.id_negocio = negocios.id_negocio
JOIN (VALUES
    ('Desayuno regional', 'Huevos, frijoles y tortilla recién hecha.', 'DEMO-001', 'Desayunos'),
    ('Comida del día', 'Plato fuerte con guarnición y agua fresca.', 'DEMO-002', 'Comidas'),
    ('Agua de fruta', 'Bebida fresca de temporada.', 'DEMO-003', 'Bebidas')
) AS datos(nombre, descripcion, codigo, categoria)
    ON categorias.nombre = datos.categoria
WHERE negocios.slug = 'mercadiyos-demo'
ON CONFLICT (id_negocio, codigo) DO UPDATE SET
    nombre = EXCLUDED.nombre,
    descripcion = EXCLUDED.descripcion,
    id_categoria = EXCLUDED.id_categoria,
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
