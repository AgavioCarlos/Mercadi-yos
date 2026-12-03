CREATE TABLE IF NOT EXISTS catalo_unidades_medida (
    id_unidad_med BIGSERIAL PRIMARY KEY,
    clave VARCHAR(10) NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_catalo_unidades_medida_clave UNIQUE (clave)
);

CREATE INDEX IF NOT EXISTS ix_catalo_unidades_medida_estatus
    ON catalo_unidades_medida (estatus);
