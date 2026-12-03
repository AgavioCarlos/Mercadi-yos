CREATE TABLE IF NOT EXISTS pedido_pedidos_detalle (
    id_pedido_detalle BIGSERIAL PRIMARY KEY,
    id_pedido BIGINT NOT NULL REFERENCES pedido_pedidos (id_pedido) ON DELETE CASCADE,
    id_producto BIGINT NOT NULL REFERENCES produc_productos (id_producto),
    cantidad SMALLINT NOT NULL CHECK (cantidad > 0),
    precio_unitario NUMERIC(10, 2) NOT NULL CHECK (precio_unitario >= 0),
    subtotal NUMERIC(10, 2) NOT NULL CHECK (subtotal >= 0)
);

CREATE INDEX IF NOT EXISTS ix_pedido_pedidos_detalle_pedido
    ON pedido_pedidos_detalle (id_pedido);
CREATE INDEX IF NOT EXISTS ix_pedido_pedidos_detalle_producto
    ON pedido_pedidos_detalle (id_producto);
