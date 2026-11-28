-- Function: comercial.TGF_Client_Update_Date
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Client_Update_Date()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
BEGIN
    IF NEW IS DISTINCT FROM OLD THEN
        NEW.fecha_actualizacion := now();
    END IF;

    RETURN NEW;
END;
$$;
