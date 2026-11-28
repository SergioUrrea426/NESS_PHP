-- Trigger: TG_Validate_Unique_Document
-- Extracted from 02-funciones-triggers.sql.

DROP TRIGGER IF EXISTS TG_Validate_Unique_Document ON comercial.clientes;
CREATE TRIGGER TG_Validate_Unique_Document
BEFORE INSERT OR UPDATE OF id_tipo_documento, numero_documento
ON comercial.clientes
FOR EACH ROW
EXECUTE FUNCTION comercial.TGF_Validate_Unique_Document();
