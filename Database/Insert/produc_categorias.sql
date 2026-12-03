INSERT INTO produc_categorias (id_negocio, nombre, orden, estatus)
SELECT id_negocio, datos.nombre, datos.orden, 'A'
FROM sistem_negocios
CROSS JOIN (VALUES ('Desayunos', 1), ('Comidas', 2), ('Bebidas', 3)) AS datos(nombre, orden)
WHERE slug = 'mercadiyos-demo'
  AND NOT EXISTS (
      SELECT 1 FROM produc_categorias categorias
      WHERE categorias.id_negocio = sistem_negocios.id_negocio
        AND categorias.nombre = datos.nombre
  );
