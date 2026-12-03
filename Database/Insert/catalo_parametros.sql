INSERT INTO catalo_parametros (clave, nombre, tipo_valor, valor_default, estatus)
VALUES
    ('ENTREGA_DOMICILIO', 'Entrega a domicilio', 'B', 'false', 'A'),
    ('PEDIDO_MINIMO', 'Pedido mínimo', 'N', '0', 'A'),
    ('NOTAS_PEDIDO', 'Notas del pedido', 'T', NULL, 'A')
ON CONFLICT (clave) DO UPDATE SET
    nombre = EXCLUDED.nombre,
    tipo_valor = EXCLUDED.tipo_valor,
    valor_default = EXCLUDED.valor_default,
    estatus = EXCLUDED.estatus,
    fecha_actualizacion = now();
