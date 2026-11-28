-- Function: comercial.FT_Total_Paid
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Total_Paid(
    p_id_venta INT
)
RETURNS NUMERIC
LANGUAGE plpgsql
STABLE
AS
$$
DECLARE
    v_pagado NUMERIC(15,2);
BEGIN
    SELECT COALESCE(SUM(valor), 0)
    INTO v_pagado
    FROM comercial.pagos
    WHERE id_venta = p_id_venta
      AND UPPER(COALESCE(estado, 'PENDIENTE')) NOT IN ('PENDIENTE', 'ANULADO', 'RECHAZADO');

    RETURN v_pagado;
END;
$$;
