CREATE TABLE IF NOT EXISTS auth_usuario_roles (
    id_usuario_roles BIGSERIAL PRIMARY KEY,
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario) ON DELETE CASCADE,
    id_rol BIGINT NOT NULL REFERENCES auth_roles (id_rol) ON DELETE CASCADE,
    CONSTRAINT uq_auth_usuario_roles UNIQUE (id_usuario, id_rol)
);

CREATE INDEX IF NOT EXISTS ix_auth_usuario_roles_rol_usuario
    ON auth_usuario_roles (id_rol, id_usuario);
