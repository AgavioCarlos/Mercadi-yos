INSERT INTO produc_imagenes (id_producto, url, orden)
SELECT productos.id_producto, datos.url, 1
FROM produc_productos productos
JOIN sistem_negocios negocios ON negocios.id_negocio = productos.id_negocio
JOIN (VALUES
    ('DEMO-001', 'https://images.unsplash.com/photo-1533089860892-a7c6f0a88666'),
    ('DEMO-002', 'https://images.unsplash.com/photo-1547592180-85f173990554'),
    ('DEMO-003', 'https://images.unsplash.com/photo-1544145945-f90425340c7e')
) AS datos(codigo, url) ON datos.codigo = productos.codigo
WHERE negocios.slug = 'mercadiyos-demo'
  AND NOT EXISTS (
      SELECT 1 FROM produc_imagenes imagenes
      WHERE imagenes.id_producto = productos.id_producto
        AND imagenes.orden = 1
  );
