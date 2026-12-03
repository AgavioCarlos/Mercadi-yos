CREATE TABLE IF NOT EXISTS sistem_negocios_usuarios (
    id_negocio_usuario BIGSERIAL PRIMARY KEY,
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio),
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario),
    id_rol BIGINT NOT NULL REFERENCES auth_roles (id_rol),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_sistem_negocios_usuarios UNIQUE (id_negocio, id_usuario, id_rol)
);

CREATE INDEX IF NOT EXISTS ix_sistem_negocios_usuarios_usuario
    ON sistem_negocios_usuarios (id_usuario, estatus);
CREATE INDEX IF NOT EXISTS ix_sistem_negocios_usuarios_rol
    ON sistem_negocios_usuarios (id_rol);
