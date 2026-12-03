CREATE TABLE IF NOT EXISTS sistem_sucursales (
    id_sucursal BIGSERIAL PRIMARY KEY,
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio),
    nombre VARCHAR(150) NOT NULL,
    horario JSONB,
    direccion TEXT NOT NULL,
    telefono VARCHAR(15),
    latitud NUMERIC(9, 6) CHECK (latitud BETWEEN -90 AND 90),
    longitud NUMERIC(9, 6) CHECK (longitud BETWEEN -180 AND 180),
    codigo_postal VARCHAR(10),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I'))
);

CREATE INDEX IF NOT EXISTS ix_sistem_sucursales_negocio_estatus
    ON sistem_sucursales (id_negocio, estatus);
CREATE INDEX IF NOT EXISTS ix_sistem_sucursales_codigo_postal
    ON sistem_sucursales (codigo_postal);