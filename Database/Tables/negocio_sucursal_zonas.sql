CREATE TABLE IF NOT EXISTS negocio_sucursal_zonas (
    id_sucursal_zona BIGSERIAL PRIMARY KEY,
    id_sucursal BIGINT NOT NULL REFERENCES sistem_sucursales (id_sucursal) ON DELETE CASCADE,
    id_zona BIGINT NOT NULL REFERENCES catalo_zonas (id_zona),
    CONSTRAINT uq_negocio_sucursal_zonas UNIQUE (id_sucursal, id_zona)
);

CREATE INDEX IF NOT EXISTS ix_negocio_sucursal_zonas_zona
    ON negocio_sucursal_zonas (id_zona);
