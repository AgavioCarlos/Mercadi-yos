CREATE TABLE IF NOT EXISTS auth_roles (
    id_rol BIGSERIAL PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    descripcion TEXT,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_auth_roles_codigo UNIQUE (codigo)
);

CREATE INDEX IF NOT EXISTS ix_auth_roles_estatus
    ON auth_roles (estatus);

