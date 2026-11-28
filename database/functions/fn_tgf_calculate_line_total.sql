-- Function: comercial.TGF_Calculate_Line_Total
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Calculate_Line_Total()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
DECLARE
    v_bruto     NUMERIC(15,2);
    v_descuento NUMERIC(15,2);
    v_impuesto  NUMERIC(15,2);
BEGIN
    v_bruto     := ROUND(NEW.cantidad * NEW.precio_unitario, 2);
    v_descuento := ROUND(v_bruto * COALESCE(NEW.porcentaje_descuento, 0) / 100, 2);
    v_impuesto  := ROUND((v_bruto - v_descuento) * COALESCE(NEW.porcentaje_impuesto, 0) / 100, 2);

    NEW.total := v_bruto - v_descuento + v_impuesto;

    RETURN NEW;
END;
$$;
