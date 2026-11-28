-- ============================================================================
-- SEED: seguridad.catalogos_generales
-- Catálogos base para Colombia y la operación comercial.
-- ============================================================================

INSERT INTO seguridad.catalogos_generales
    (tipo_catalogo, id_padre, codigo, nombre, estado)
VALUES
    ('PAIS', NULL, 'CO', 'Colombia', TRUE),
    ('TIPO_DOCUMENTO', NULL, 'CC', 'Cédula de ciudadanía', TRUE),
    ('TIPO_DOCUMENTO', NULL, 'CE', 'Cédula de extranjería', TRUE),
    ('TIPO_DOCUMENTO', NULL, 'NIT', 'NIT', TRUE),
    ('TIPO_DOCUMENTO', NULL, 'PAS', 'Pasaporte', TRUE),
    ('CATEGORIA_PRODUCTO', NULL, 'GENERAL', 'General', TRUE),
    ('CATEGORIA_PRODUCTO', NULL, 'TECNOLOGIA', 'Tecnología', TRUE),
    ('CATEGORIA_PRODUCTO', NULL, 'SERVICIOS', 'Servicios', TRUE),
    ('MARCA', NULL, 'GENERICA', 'Genérica', TRUE),
    ('UNIDAD_MEDIDA', NULL, 'UND', 'Unidad', TRUE),
    ('UNIDAD_MEDIDA', NULL, 'HORA', 'Hora', TRUE),
    ('UNIDAD_MEDIDA', NULL, 'SERV', 'Servicio', TRUE),
    ('METODO_PAGO', NULL, 'EFECTIVO', 'Efectivo', TRUE),
    ('METODO_PAGO', NULL, 'TRANSFERENCIA', 'Transferencia bancaria', TRUE),
    ('METODO_PAGO', NULL, 'TARJETA', 'Tarjeta', TRUE),
    ('METODO_PAGO', NULL, 'CREDITO', 'Crédito', TRUE)
ON CONFLICT (tipo_catalogo, codigo) DO UPDATE
SET id_padre = EXCLUDED.id_padre,
    nombre = EXCLUDED.nombre,
    estado = EXCLUDED.estado;

INSERT INTO seguridad.catalogos_generales
    (tipo_catalogo, id_padre, codigo, nombre, estado)
SELECT
    'DEPARTAMENTO',
    pais.id_catalogo,
    departamento.codigo,
    departamento.nombre,
    TRUE
FROM (
    VALUES
        ('ANT', 'Antioquia'),
        ('CUN', 'Cundinamarca'),
        ('VAC', 'Valle del Cauca')
) AS departamento(codigo, nombre)
CROSS JOIN seguridad.catalogos_generales AS pais
WHERE pais.tipo_catalogo = 'PAIS'
  AND pais.codigo = 'CO'
ON CONFLICT (tipo_catalogo, codigo) DO UPDATE
SET id_padre = EXCLUDED.id_padre,
    nombre = EXCLUDED.nombre,
    estado = EXCLUDED.estado;

INSERT INTO seguridad.catalogos_generales
    (tipo_catalogo, id_padre, codigo, nombre, estado)
SELECT
    'CIUDAD',
    departamento.id_catalogo,
    ciudad.codigo,
    ciudad.nombre,
    TRUE
FROM (
    VALUES
        ('ANT', 'MED', 'Medellín'),
        ('CUN', 'BOG', 'Bogotá'),
        ('VAC', 'CAL', 'Cali')
) AS ciudad(codigo_departamento, codigo, nombre)
JOIN seguridad.catalogos_generales AS departamento
  ON departamento.tipo_catalogo = 'DEPARTAMENTO'
 AND departamento.codigo = ciudad.codigo_departamento
WHERE TRUE
ON CONFLICT (tipo_catalogo, codigo) DO UPDATE
SET id_padre = EXCLUDED.id_padre,
    nombre = EXCLUDED.nombre,
    estado = EXCLUDED.estado;