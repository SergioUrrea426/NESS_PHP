-- Function: comercial.FT_Client_Total_Sales
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Client_Total_Sales(
    p_id_cliente INT
)
RETURNS NUMERIC
LANGUAGE plpgsql
STABLE
AS
$$
DECLARE
    v_total NUMERIC(15,2);
BEGIN
    IF NOT comercial.FT_Client_Exists(p_id_cliente) THEN
        RAISE EXCEPTION 'No existe el cliente con el id %', p_id_cliente;
    END IF;

    SELECT COALESCE(SUM(total), 0)
    INTO v_total
    FROM comercial.ventas
    WHERE id_cliente = p_id_cliente
      AND estado IN ('CONFIRMADA', 'FACTURADA');

    RETURN v_total;
END;
$$;
