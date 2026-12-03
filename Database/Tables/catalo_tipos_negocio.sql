CREATE TABLE IF NOT EXISTS catalo_tipos_negocio (
    id_tipo_negocio BIGSERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_catalo_tipos_negocio_nombre UNIQUE (nombre)
);

CREATE INDEX IF NOT EXISTS ix_catalo_tipos_negocio_estatus
    ON catalo_tipos_negocio (estatus);
