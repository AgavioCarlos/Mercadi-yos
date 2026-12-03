CREATE TABLE IF NOT EXISTS clien_direcciones (
    id_direccion BIGSERIAL PRIMARY KEY,
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario) ON DELETE CASCADE,
    alias VARCHAR(50),
    calle VARCHAR(150) NOT NULL,
    numero_exterior VARCHAR(10),
    numero_interior VARCHAR(10),
    colonia VARCHAR(100),
    codigo_postal VARCHAR(10),
    ciudad VARCHAR(100),
    estado VARCHAR(100),
    referencias TEXT,
    latitud NUMERIC(9, 6) CHECK (latitud BETWEEN -90 AND 90),
    longitud NUMERIC(9, 6) CHECK (longitud BETWEEN -180 AND 180),
    es_principal BOOLEAN NOT NULL DEFAULT false,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS ix_clien_direcciones_usuario_estatus
    ON clien_direcciones (id_usuario, estatus);
CREATE UNIQUE INDEX IF NOT EXISTS uq_clien_direcciones_principal
    ON clien_direcciones (id_usuario)
    WHERE es_principal AND estatus = 'A';
CREATE INDEX IF NOT EXISTS ix_clien_direcciones_codigo_postal
    ON clien_direcciones (codigo_postal);
