-- Trigger: TG_Calculate_Line_Total
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Calculate_Line_Total ON comercial.detalle_venta;
CREATE TRIGGER TG_Calculate_Line_Total
BEFORE INSERT OR UPDATE
ON comercial.detalle_venta
FOR EACH ROW
EXECUTE FUNCTION comercial.TGF_Calculate_Line_Total();
