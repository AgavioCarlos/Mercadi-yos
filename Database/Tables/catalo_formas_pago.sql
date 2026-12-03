CREATE TABLE IF NOT EXISTS catalo_formas_pago (
    id_forma_pago BIGSERIAL PRIMARY KEY,
    clave VARCHAR(20) NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_catalo_formas_pago_clave UNIQUE (clave)
);

CREATE INDEX IF NOT EXISTS ix_catalo_formas_pago_estatus
    ON catalo_formas_pago (estatus);
