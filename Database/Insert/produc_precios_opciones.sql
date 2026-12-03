INSERT INTO produc_precios_opciones (id_producto, nombre, precio_adicional)
SELECT productos.id_producto, datos.nombre, datos.precio
FROM produc_productos productos
JOIN sistem_negocios negocios ON negocios.id_negocio = productos.id_negocio
JOIN (VALUES
    ('Extra queso', 15.00::numeric, 'DEMO-001'),
    ('Porción grande', 20.00::numeric, 'DEMO-002'),
    ('Sin hielo', 0.00::numeric, 'DEMO-003')
) AS datos(nombre, precio, codigo) ON datos.codigo = productos.codigo
WHERE negocios.slug = 'mercadiyos-demo'
  AND NOT EXISTS (
      SELECT 1 FROM produc_precios_opciones opciones
      WHERE opciones.id_producto = productos.id_producto
        AND opciones.nombre = datos.nombre
  );
