-- Trigger: TG_Default_Client_Status
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Default_Client_Status ON comercial.clientes;
CREATE TRIGGER TG_Default_Client_Status
BEFORE INSERT
ON comercial.clientes
FOR EACH ROW
EXECUTE FUNCTION comercial.TGF_Default_Client_Status();
