CREATE TABLE IF NOT EXISTS negocio_resenas (
    id_resena BIGSERIAL PRIMARY KEY,
    id_pedido BIGINT REFERENCES pedido_pedidos (id_pedido),
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio),
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario),
    calificacion SMALLINT NOT NULL CHECK (calificacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT uq_negocio_resenas_pedido UNIQUE (id_pedido)
);

CREATE INDEX IF NOT EXISTS ix_negocio_resenas_negocio_fecha
    ON negocio_resenas (id_negocio, fecha_creacion DESC);
CREATE INDEX IF NOT EXISTS ix_negocio_resenas_usuario
    ON negocio_resenas (id_usuario);
