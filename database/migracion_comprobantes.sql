ALTER TABLE compras
    ADD COLUMN estado_comprobante ENUM('comprobante disponible', 'no disponible', 'en proceso')
        NOT NULL DEFAULT 'en proceso',
    ADD COLUMN folio_comprobante VARCHAR(60) NULL,
    ADD COLUMN fecha_comprobante DATETIME NULL;

ALTER TABLE garantias
    ADD COLUMN estado_comprobante ENUM('comprobante disponible', 'no disponible', 'en proceso')
        NOT NULL DEFAULT 'en proceso',
    ADD COLUMN folio_comprobante_garantia VARCHAR(60) NULL,
    ADD COLUMN fecha_garantia DATETIME NULL;

ALTER TABLE devoluciones
    ADD COLUMN fecha_devolucion_cliente DATE NOT NULL,
    ADD COLUMN comprobante_devolucion VARCHAR(100) NULL,
    ADD COLUMN estado_comprobante ENUM('comprobante disponible', 'no disponible', 'en proceso')
        NOT NULL DEFAULT 'en proceso';
