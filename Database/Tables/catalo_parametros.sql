CREATE TABLE IF NOT EXISTS catalo_parametros (
    id_parametro BIGSERIAL PRIMARY KEY,
    clave VARCHAR(50) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    tipo_valor CHAR(1) NOT NULL CHECK (tipo_valor IN ('B', 'N', 'T')),
    valor_default VARCHAR(50),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_catalo_parametros_clave UNIQUE (clave)
);

CREATE INDEX IF NOT EXISTS ix_catalo_parametros_estatus
    ON catalo_parametros (estatus);
