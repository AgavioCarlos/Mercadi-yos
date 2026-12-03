CREATE TABLE IF NOT EXISTS pedido_estatus_historial (
    id_historial BIGSERIAL PRIMARY KEY,
    id_pedido BIGINT NOT NULL REFERENCES pedido_pedidos (id_pedido) ON DELETE CASCADE,
    estatus_pedido CHAR(1) NOT NULL CHECK (estatus_pedido IN ('S', 'C', 'P', 'T', 'E', 'X')),
    comentario TEXT,
    id_usuario_cambio BIGINT REFERENCES auth_usuarios (id_usuario),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS ix_pedido_estatus_historial_pedido_fecha
    ON pedido_estatus_historial (id_pedido, fecha_creacion DESC);
CREATE INDEX IF NOT EXISTS ix_pedido_estatus_historial_usuario
    ON pedido_estatus_historial (id_usuario_cambio);
