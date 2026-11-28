-- Function: comercial.TGF_Generate_Commission
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Generate_Commission()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
DECLARE
    v_porcentaje CONSTANT NUMERIC(5,2) := 5.00;   -- << AJUSTAR
    v_valor      NUMERIC(15,2);
    v_recaudada  BOOLEAN;
BEGIN
    -- Evita duplicar la comisión si la venta ya tiene una
    IF EXISTS (
        SELECT 1
        FROM comercial.comisiones
        WHERE id_venta = NEW.id_venta
    ) THEN
        RETURN NULL;
    END IF;

    v_valor     := comercial.FT_Commission_Value(NEW.id_venta, v_porcentaje);
    v_recaudada := NEW.total > 0 AND comercial.FT_Remaining_Balance(NEW.id_venta) <= 0;

    INSERT INTO comercial.comisiones
    (
        id_venta,
        id_vendedor,
        porcentaje,
        valor_comision,
        estado,
        fecha_pago
    )
    VALUES
    (
        NEW.id_venta,
        NEW.id_vendedor,
        v_porcentaje,
        v_valor,
        CASE WHEN v_recaudada THEN 'PAGADA' ELSE 'PENDIENTE' END,
        CASE WHEN v_recaudada THEN now() ELSE NULL END
    );

    RETURN NULL;
END;
$$;
