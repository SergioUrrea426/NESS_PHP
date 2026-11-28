-- Function: comercial.TGF_Default_Client_Status
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Default_Client_Status()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
BEGIN
    IF NEW.etapa_cliente IS NULL THEN
        NEW.etapa_cliente := 'PROSPECTO';
    END IF;

    IF NEW.fecha_creacion IS NULL THEN
        NEW.fecha_creacion := now();
    END IF;

    RETURN NEW;
END;
$$;
