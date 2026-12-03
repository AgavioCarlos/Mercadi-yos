CREATE TABLE IF NOT EXISTS sistem_negocios (
    id_negocio BIGSERIAL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    id_tipo_negocio BIGINT NOT NULL REFERENCES catalo_tipos_negocio (id_tipo_negocio),
    descripcion TEXT,
    slug VARCHAR(160) NOT NULL,
    logo_url TEXT,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_sistem_negocios_slug UNIQUE (slug)
);

CREATE INDEX IF NOT EXISTS ix_sistem_negocios_tipo_estatus
    ON sistem_negocios (id_tipo_negocio, estatus);
