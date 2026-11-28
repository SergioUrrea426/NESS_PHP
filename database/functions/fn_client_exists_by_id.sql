-- Function: comercial.FT_Client_Exists
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Client_Exists(
    p_id_cliente INT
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
        WHERE id_cliente = p_id_cliente
    );
END;
$$;
