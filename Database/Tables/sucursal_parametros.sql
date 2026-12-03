CREATE TABLE IF NOT EXISTS sucursal_parametros (
    id_sucursal_param BIGSERIAL PRIMARY KEY,
    id_sucursal BIGINT NOT NULL REFERENCES sistem_sucursales (id_sucursal) ON DELETE CASCADE,
    id_parametro BIGINT NOT NULL REFERENCES catalo_parametros (id_parametro),
    valor VARCHAR(50),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    CONSTRAINT uq_sucursal_parametros UNIQUE (id_sucursal, id_parametro)
);

CREATE INDEX IF NOT EXISTS ix_sucursal_parametros_parametro
    ON sucursal_parametros (id_parametro);
