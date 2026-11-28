-- Function: comercial.FT_Commission_Value
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Commission_Value(
    p_id_venta   INT,
    p_porcentaje NUMERIC
)
RETURNS NUMERIC
LANGUAGE plpgsql
STABLE
AS
$$
DECLARE
    v_base NUMERIC(15,2);
BEGIN
    IF p_porcentaje IS NULL OR p_porcentaje < 0 OR p_porcentaje > 100 THEN
        RAISE EXCEPTION 'El porcentaje de comisión debe estar entre 0 y 100.';
    END IF;

    SELECT subtotal - descuento_total
    INTO v_base
    FROM comercial.ventas
    WHERE id_venta = p_id_venta;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'No existe la venta con el id %', p_id_venta;
    END IF;

    RETURN ROUND(v_base * p_porcentaje / 100, 2);
END;
$$;
