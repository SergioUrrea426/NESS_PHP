-- Trigger: TG_Generate_Commission
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Generate_Commission ON comercial.ventas;
CREATE TRIGGER TG_Generate_Commission
AFTER UPDATE OF estado
ON comercial.ventas
FOR EACH ROW
WHEN (NEW.estado = 'FACTURADA' AND OLD.estado IS DISTINCT FROM NEW.estado)
EXECUTE FUNCTION comercial.TGF_Generate_Commission();
