CREATE TABLE IF NOT EXISTS notif_dispositivos (
    id_dispositivo BIGSERIAL PRIMARY KEY,
    id_usuario BIGINT NOT NULL REFERENCES auth_usuarios (id_usuario) ON DELETE CASCADE,
    push_token VARCHAR(255) NOT NULL,
    plataforma CHAR(1) NOT NULL CHECK (plataforma IN ('A', 'I', 'W')),
    activo BOOLEAN NOT NULL DEFAULT true,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    CONSTRAINT uq_notif_dispositivos_push_token UNIQUE (push_token)
);

CREATE INDEX IF NOT EXISTS ix_notif_dispositivos_usuario_activo
    ON notif_dispositivos (id_usuario, activo);
