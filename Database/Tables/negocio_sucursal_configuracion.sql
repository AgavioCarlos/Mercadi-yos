CREATE TABLE IF NOT EXISTS negocio_sucursal_configuracion (
    id_sucursal_config BIGSERIAL PRIMARY KEY,
    id_sucursal BIGINT NOT NULL REFERENCES sistem_sucursales (id_sucursal) ON DELETE CASCADE,
    acepta_pedidos BOOLEAN NOT NULL DEFAULT true,
    entrega_domicilio BOOLEAN NOT NULL DEFAULT false,
    acepta_devoluciones BOOLEAN NOT NULL DEFAULT false,
    costo_envio NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (costo_envio >= 0),
    pedido_minimo NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (pedido_minimo >= 0),
    autoriza_pedidos_automaticamente BOOLEAN NOT NULL DEFAULT false,
    acepta_pedidos_programados BOOLEAN NOT NULL DEFAULT false,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    CONSTRAINT uq_negocio_sucursal_configuracion_sucursal UNIQUE (id_sucursal)
);
