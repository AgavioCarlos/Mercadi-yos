CREATE TABLE IF NOT EXISTS produc_sucursal_productos (
    id_suc_produc BIGSERIAL PRIMARY KEY,
    id_sucursal BIGINT NOT NULL REFERENCES sistem_sucursales (id_sucursal) ON DELETE CASCADE,
    id_producto BIGINT NOT NULL REFERENCES produc_productos (id_producto) ON DELETE CASCADE,
    precio NUMERIC(10, 2) NOT NULL CHECK (precio >= 0),
    disponible BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT uq_produc_sucursal_productos UNIQUE (id_sucursal, id_producto)
);

CREATE INDEX IF NOT EXISTS ix_produc_sucursal_productos_producto
    ON produc_sucursal_productos (id_producto);
CREATE INDEX IF NOT EXISTS ix_produc_sucursal_productos_disponible
    ON produc_sucursal_productos (id_sucursal, disponible);
