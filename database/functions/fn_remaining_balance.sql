-- Function: comercial.FT_Remaining_Balance
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Remaining_Balance(
    p_id_venta INT
)
RETURNS NUMERIC
LANGUAGE plpgsql
STABLE
AS
$$
DECLARE
    v_total NUMERIC(15,2);
BEGIN
    SELECT total
    INTO v_total
    FROM comercial.ventas
    WHERE id_venta = p_id_venta;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'No existe la venta con el id %', p_id_venta;
    END IF;

    RETURN v_total - comercial.FT_Total_Paid(p_id_venta);
END;
$$;
