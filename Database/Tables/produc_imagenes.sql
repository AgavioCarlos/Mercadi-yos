CREATE TABLE IF NOT EXISTS produc_imagenes (
    id_imagen BIGSERIAL PRIMARY KEY,
    id_producto BIGINT NOT NULL REFERENCES produc_productos (id_producto) ON DELETE CASCADE,
    url TEXT NOT NULL,
    orden SMALLINT NOT NULL DEFAULT 0,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS ix_produc_imagenes_producto_orden
    ON produc_imagenes (id_producto, orden);
