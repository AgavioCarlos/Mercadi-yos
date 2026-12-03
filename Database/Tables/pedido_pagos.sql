CREATE TABLE IF NOT EXISTS pedido_pagos (
    id_pago BIGSERIAL PRIMARY KEY,
    id_pedido BIGINT NOT NULL REFERENCES pedido_pedidos (id_pedido) ON DELETE CASCADE,
    id_forma_pago BIGINT NOT NULL REFERENCES catalo_formas_pago (id_forma_pago),
    monto NUMERIC(10, 2) NOT NULL CHECK (monto >= 0),
    estatus_pago CHAR(1) NOT NULL DEFAULT 'P' CHECK (estatus_pago IN ('P', 'A', 'R', 'D')),
    referencia VARCHAR(100),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS ix_pedido_pagos_pedido
    ON pedido_pagos (id_pedido);
CREATE INDEX IF NOT EXISTS ix_pedido_pagos_estatus
    ON pedido_pagos (estatus_pago);
