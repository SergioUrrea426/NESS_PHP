-- Function: comercial.FT_Client_Exists
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Client_Exists(
    p_id_tipo_documento  INT,
    p_numero_documento   VARCHAR,
    p_id_cliente_excluir INT DEFAULT NULL
)
RETURNS BOOLEAN
LANGUAGE plpgsql
STABLE
AS
$$
BEGIN
    RETURN EXISTS (
        SELECT 1
        FROM comercial.clientes
        WHERE id_tipo_documento = p_id_tipo_documento
          AND numero_documento  = p_numero_documento
          AND (p_id_cliente_excluir IS NULL OR id_cliente <> p_id_cliente_excluir)
    );
END;
$$;
