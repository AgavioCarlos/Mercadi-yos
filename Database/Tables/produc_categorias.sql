CREATE TABLE IF NOT EXISTS produc_categorias (
    id_categoria BIGSERIAL PRIMARY KEY,
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio) ON DELETE CASCADE,
    nombre VARCHAR(100) NOT NULL,
    orden SMALLINT NOT NULL DEFAULT 0,
    imagen_url TEXT,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I'))
);

CREATE INDEX IF NOT EXISTS ix_produc_categorias_negocio_estatus_orden
    ON produc_categorias (id_negocio, estatus, orden);
