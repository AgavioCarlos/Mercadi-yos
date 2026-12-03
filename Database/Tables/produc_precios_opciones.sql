CREATE TABLE IF NOT EXISTS produc_precios_opciones (
    id_precio_opc BIGSERIAL PRIMARY KEY,
    id_producto BIGINT NOT NULL REFERENCES produc_productos (id_producto) ON DELETE CASCADE,
    nombre VARCHAR(100) NOT NULL,
    precio_adicional NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (precio_adicional >= 0)
);

CREATE INDEX IF NOT EXISTS ix_produc_precios_opciones_producto
    ON produc_precios_opciones (id_producto);
