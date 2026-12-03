INSERT INTO catalo_zonas (nombre, codigo_postal, estatus)
SELECT datos.nombre, datos.codigo_postal, 'A'
FROM (VALUES
    ('Plan de Arroyos centro', '93695'),
    ('Plan de Arroyos norte', '93695'),
    ('Plan de Arroyos sur', '93695')
) AS datos(nombre, codigo_postal)
WHERE NOT EXISTS (
    SELECT 1
    FROM catalo_zonas zonas
    WHERE zonas.nombre = datos.nombre
      AND zonas.codigo_postal = datos.codigo_postal
);
