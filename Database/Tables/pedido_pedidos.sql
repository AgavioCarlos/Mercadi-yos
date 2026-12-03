CREATE TABLE IF NOT EXISTS pedido_pedidos (
    id_pedido BIGSERIAL PRIMARY KEY,
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio),
    id_sucursal BIGINT NOT NULL REFERENCES sistem_sucursales (id_sucursal),
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario),
    id_forma_pago BIGINT REFERENCES catalo_formas_pago (id_forma_pago),
    estatus_pedido CHAR(1) NOT NULL DEFAULT 'S' CHECK (estatus_pedido IN ('S', 'C', 'P', 'T', 'E', 'X')),
    subtotal NUMERIC(10, 2) NOT NULL CHECK (subtotal >= 0),
    costo_envio NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (costo_envio >= 0),
    descuento NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (descuento >= 0),
    total NUMERIC(10, 2) NOT NULL CHECK (total >= 0),
    tipo_entrega CHAR(1) NOT NULL CHECK (tipo_entrega IN ('D', 'R')),
    fecha_programada TIMESTAMPTZ,
    direccion_entrega TEXT,
    codigo_postal VARCHAR(10),
    latitud NUMERIC(9, 6) CHECK (latitud BETWEEN -90 AND 90),
    longitud NUMERIC(9, 6) CHECK (longitud BETWEEN -180 AND 180),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS ix_pedido_pedidos_negocio_estatus
    ON pedido_pedidos (id_negocio, estatus_pedido);
CREATE INDEX IF NOT EXISTS ix_pedido_pedidos_sucursal
    ON pedido_pedidos (id_sucursal);
CREATE INDEX IF NOT EXISTS ix_pedido_pedidos_usuario_fecha
    ON pedido_pedidos (id_usuario, fecha_creacion DESC);
