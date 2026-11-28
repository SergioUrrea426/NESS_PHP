CREATE OR REPLACE PROCEDURE comercial.PA_Change_Sale_Status(
    p_id_venta INT,
    p_nuevo_estado estado_venta_enum
)
LANGUAGE plpgsql
AS
$$
BEGIN

    -- Validación si la venta existe
    IF NOT EXISTS(
        SELECT 1
        FROM comercial.ventas
        WHERE id_venta = p_id_venta
    ) THEN
        RAISE EXCEPTION 'La venta con el id % no existe.', p_id_venta;
    END IF;

    -- Validar que el estado sea diferente
    IF EXISTS(
        SELECT 1
        FROM comercial.ventas
        WHERE id_venta = p_id_venta
          AND estado = p_nuevo_estado
    ) THEN
        RAISE EXCEPTION 'La venta ya se encuentra en el estado %.', p_nuevo_estado;
    END IF;

    UPDATE comercial.ventas
    SET
        estado = p_nuevo_estado,
        fecha_confirmacion = CASE
                                WHEN p_nuevo_estado = 'CONFIRMADA'
                                THEN NOW()
                                ELSE fecha_confirmacion
                             END,
        fecha_actualizacion = NOW()
    WHERE id_venta = p_id_venta;

END;
$$;