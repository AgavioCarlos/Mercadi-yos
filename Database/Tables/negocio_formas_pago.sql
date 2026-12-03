CREATE TABLE IF NOT EXISTS negocio_formas_pago (
    id_negocio_forma_pago BIGSERIAL PRIMARY KEY,
    id_negocio BIGINT NOT NULL REFERENCES sistem_negocios (id_negocio) ON DELETE CASCADE,
    id_forma_pago BIGINT NOT NULL REFERENCES catalo_formas_pago (id_forma_pago),
    CONSTRAINT uq_negocio_formas_pago UNIQUE (id_negocio, id_forma_pago)
);

CREATE INDEX IF NOT EXISTS ix_negocio_formas_pago_forma
    ON negocio_formas_pago (id_forma_pago);
