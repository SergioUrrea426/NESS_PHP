-- Trigger: TG_Update_Sale_Balance
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Update_Sale_Balance ON comercial.pagos;
CREATE TRIGGER TG_Update_Sale_Balance
AFTER INSERT OR UPDATE OR DELETE
ON comercial.pagos
FOR EACH ROW
EXECUTE FUNCTION comercial.TGF_Update_Sale_Balance();
