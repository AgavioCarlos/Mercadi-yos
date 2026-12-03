INSERT INTO produc_sucursal_productos (id_sucursal, id_producto, precio, disponible)
SELECT sucursales.id_sucursal, productos.id_producto, datos.precio, true
FROM sistem_sucursales sucursales
JOIN sistem_negocios negocios ON negocios.id_negocio = sucursales.id_negocio
JOIN produc_productos productos ON productos.id_negocio = negocios.id_negocio
JOIN (VALUES
    ('DEMO-001', 85.00::numeric),
    ('DEMO-002', 110.00::numeric),
    ('DEMO-003', 35.00::numeric)
) AS datos(codigo, precio) ON datos.codigo = productos.codigo
WHERE negocios.slug = 'mercadiyos-demo'
  AND sucursales.nombre = 'Sucursal Centro'
ON CONFLICT (id_sucursal, id_producto) DO UPDATE SET
    precio = EXCLUDED.precio,
    disponible = EXCLUDED.disponible;
