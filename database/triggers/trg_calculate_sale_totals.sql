-- Trigger: TG_Calculate_Sale_Totals
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Calculate_Sale_Totals ON comercial.detalle_venta;
CREATE TRIGGER TG_Calculate_Sale_Totals
AFTER INSERT OR UPDATE OR DELETE
ON comercial.detalle_venta
FOR EACH ROW
EXECUTE FUNCTION comercial.TGF_Calculate_Sale_Totals();
