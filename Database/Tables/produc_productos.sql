CREATE TABLE IF NOT EXISTS produc_productos (
    id_producto BIGSERIAL PRIMARY KEY,
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio),
    id_categoria BIGINT REFERENCES produc_categorias (id_categoria),
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    codigo VARCHAR(50),
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT now(),
    fecha_actualizacion TIMESTAMPTZ,
    estatus CHAR(1) NOT NULL DEFAULT 'A' CHECK (estatus IN ('A', 'I')),
    CONSTRAINT uq_produc_productos_negocio_codigo UNIQUE (id_negocio, codigo)
);

CREATE INDEX IF NOT EXISTS ix_produc_productos_negocio_estatus
    ON produc_productos (id_negocio, estatus);
CREATE INDEX IF NOT EXISTS ix_produc_productos_categoria_estatus
    ON produc_productos (id_categoria, estatus);

CREATE OR REPLACE FUNCTION validar_limite_productos_negocio()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.estatus = 'A'
       AND (
           TG_OP = 'INSERT'
           OR OLD.estatus <> 'A'
           OR OLD.id_negocio <> NEW.id_negocio
       )
       AND (
           SELECT COUNT(*)
           FROM produc_productos
           WHERE id_negocio = NEW.id_negocio
             AND estatus = 'A'
       ) >= 100 THEN
        RAISE EXCEPTION 'El negocio % no puede tener mas de 100 productos activos', NEW.id_negocio;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_validar_limite_productos_negocio ON produc_productos;
CREATE TRIGGER trg_validar_limite_productos_negocio
    BEFORE INSERT OR UPDATE OF id_negocio, estatus ON produc_productos
    FOR EACH ROW
    EXECUTE FUNCTION validar_limite_productos_negocio();
