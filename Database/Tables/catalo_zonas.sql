CREATE TABLE IF NOT EXISTS catalo_zonas (
    id_zona BIGSERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    codigo_postal VARCHAR(10) NOT NULL,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I'))
);

CREATE INDEX IF NOT EXISTS ix_catalo_zonas_codigo_postal_estatus
    ON catalo_zonas (codigo_postal, estatus);
