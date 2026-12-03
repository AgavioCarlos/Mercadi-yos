CREATE TABLE IF NOT EXISTS auth_usuarios (
    id_usuario BIGSERIAL PRIMARY KEY,
    id_persona BIGINT NOT NULL REFERENCES sistem_personas (id_persona),
    usuario VARCHAR(50),
    contrasena VARCHAR(255) NOT NULL,
    verificado BOOLEAN NOT NULL DEFAULT false,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_auth_usuarios_persona UNIQUE (id_persona),
    CONSTRAINT uq_auth_usuarios_usuario UNIQUE (usuario)
);

CREATE INDEX IF NOT EXISTS ix_auth_usuarios_estatus_verificado
    ON auth_usuarios (estatus, verificado);
