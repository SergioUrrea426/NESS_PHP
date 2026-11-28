CREATE OR REPLACE PROCEDURE comercial.PA_Assign_Advisor(
    p_id_cliente INT,
    p_id_responsable INT
)
LANGUAGE plpgsql
AS
$$
BEGIN
    -- Validación si el cliente existe
    IF NOT EXISTS (
        SELECT 1
        FROM comercial.clientes
        WHERE id_cliente = p_id_cliente
    ) THEN
        RAISE EXCEPTION 'El cliente con el id % no existe.', p_id_cliente;
    END IF;

    -- Validación si el asesor existe
    IF NOT EXISTS (
        SELECT 1
        FROM seguridad.usuarios
        WHERE id_usuario = p_id_responsable
    ) THEN
        RAISE EXCEPTION 'El asesor con el id % no existe.', p_id_responsable;
    END IF;

    -- Validación si el cliente ya tiene asignado ese asesor
    IF EXISTS (
        SELECT 1
        FROM comercial.clientes
        WHERE id_cliente = p_id_cliente
          AND id_responsable = p_id_responsable
    ) THEN
        RAISE EXCEPTION 'El cliente ya tiene asignado el asesor con el id %.', p_id_responsable;
    END IF;

    -- Actualizar asesor
    UPDATE comercial.clientes
    SET id_responsable = p_id_responsable,
        fecha_actualizacion = NOW()
    WHERE id_cliente = p_id_cliente;

END;
$$;