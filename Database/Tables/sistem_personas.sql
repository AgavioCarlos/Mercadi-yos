CREATE TABLE IF NOT EXISTS sistem_personas (
    id_persona BIGSERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(100),
    apellido_materno VARCHAR(100),
    sexo CHAR(1) CHECK (sexo IN ('M', 'F', 'O')),
    telefono VARCHAR(15),
    correo VARCHAR(150),
    fecha_nacimiento DATE,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I'))
);

CREATE UNIQUE INDEX IF NOT EXISTS uq_sistem_personas_telefono
    ON sistem_personas (telefono)
    WHERE telefono IS NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_sistem_personas_correo
    ON sistem_personas (correo)
    WHERE correo IS NOT NULL;
CREATE INDEX IF NOT EXISTS ix_sistem_personas_estatus
    ON sistem_personas (estatus);
