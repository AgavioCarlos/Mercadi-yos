CREATE TABLE IF NOT EXISTS pedido_devoluciones (
    id_devolucion BIGSERIAL PRIMARY KEY,
    id_pedido BIGINT NOT NULL REFERENCES pedido_pedidos (id_pedido) ON DELETE CASCADE,
    motivo TEXT NOT NULL,
    estatus_devolucion CHAR(1) NOT NULL DEFAULT 'S' CHECK (estatus_devolucion IN ('S', 'A', 'R', 'C')),
    monto_reembolso NUMERIC(10, 2) CHECK (monto_reembolso >= 0),
    id_usuario_solicito BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS ix_pedido_devoluciones_pedido
    ON pedido_devoluciones (id_pedido);
CREATE INDEX IF NOT EXISTS ix_pedido_devoluciones_estatus
    ON pedido_devoluciones (estatus_devolucion);
