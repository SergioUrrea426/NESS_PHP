-- Function: comercial.TGF_Validate_Unique_Document
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Validate_Unique_Document()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
BEGIN
    IF comercial.FT_Client_Exists(NEW.id_tipo_documento, NEW.numero_documento, NEW.id_cliente) THEN
        RAISE EXCEPTION 'El documento % ya se encuentra registrado.', NEW.numero_documento;
    END IF;

    RETURN NEW;
END;
$$;
