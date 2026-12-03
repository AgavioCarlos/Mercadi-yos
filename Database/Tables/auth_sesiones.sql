CREATE TABLE IF NOT EXISTS auth_sesiones (
    id_sesion BIGSERIAL PRIMARY KEY,
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario) ON DELETE CASCADE,
    refresh_token_hash VARCHAR(255) NOT NULL,
    dispositivo VARCHAR(150),
    revocado BOOLEAN NOT NULL DEFAULT false,
    fecha_expiracion TIMESTAMPTZ NOT NULL,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT uq_auth_sesiones_refresh_token_hash UNIQUE (refresh_token_hash)
);

CREATE INDEX IF NOT EXISTS ix_auth_sesiones_usuario_revocado
    ON auth_sesiones (id_usuario, revocado);
CREATE INDEX IF NOT EXISTS ix_auth_sesiones_expiracion
    ON auth_sesiones (fecha_expiracion);
