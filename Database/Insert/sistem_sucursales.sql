INSERT INTO sistem_sucursales (id_negocio, nombre, horario, direccion, codigo_postal, latitud, longitud, estatus)
SELECT
    id_negocio,
    'Sucursal Centro',
    '{"texto":"Lun - Sáb, 08:00 - 20:00"}'::jsonb,
    'Centro de Plan de Arroyos, Veracruz',
    '93695',
    19.893056,
    -97.109722,
    'A'
FROM sistem_negocios
WHERE slug = 'mercadiyos-demo'
  AND NOT EXISTS (
      SELECT 1 FROM sistem_sucursales
      WHERE id_negocio = sistem_negocios.id_negocio
        AND nombre = 'Sucursal Centro'
  );
