-- Trigger: TG_Client_Update_Date
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Client_Update_Date ON comercial.clientes;
CREATE TRIGGER TG_Client_Update_Date
BEFORE UPDATE
ON comercial.clientes
FOR EACH ROW
EXECUTE FUNCTION comercial.TGF_Client_Update_Date();
