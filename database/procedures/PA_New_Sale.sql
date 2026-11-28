CREATE OR REPLACE PROCEDURE comercial.PA_New_Sale(
    p_id_cliente INT,
    p_id_oportunidad INT,
    p_id_vendedor INT,
    p_fecha_vencimiento TIMESTAMP,
    p_condiciones_pago VARCHAR(20),
    p_observaciones VARCHAR(255)
)
LANGUAGE plpgsql
AS
$$
BEGIN

    -- Validación si el cliente existe
    IF NOT EXISTS(
        SELECT 1
        FROM comercial.clientes
        WHERE id_cliente = p_id_cliente
    ) THEN
        RAISE EXCEPTION 'El cliente con el id % no existe.', p_id_cliente;
    END IF;

    -- Validación si la oportunidad existe
    IF p_id_oportunidad IS NOT NULL THEN
        IF NOT EXISTS(
            SELECT 1
            FROM comercial.oportunidades
            WHERE id_oportunidad = p_id_oportunidad
              AND id_cliente = p_id_cliente
        ) THEN
            RAISE EXCEPTION 'La oportunidad % no pertenece al cliente %.',
                p_id_oportunidad, p_id_cliente;
        END IF;
    END IF;

    -- Validación si el vendedor existe
    IF NOT EXISTS(
        SELECT 1
        FROM seguridad.usuarios
        WHERE id_usuario = p_id_vendedor
    ) THEN
        RAISE EXCEPTION 'El vendedor con el id % no existe.', p_id_vendedor;
    END IF;

    INSERT INTO comercial.ventas(
        id_cliente,
        id_oportunidad,
        id_vendedor,
        estado,
        fecha_vencimiento,
        condiciones_pago,
        observaciones,
        fecha_actualizacion
    )
    VALUES(
        p_id_cliente,
        p_id_oportunidad,
        p_id_vendedor,
        'COTIZACION',
        p_fecha_vencimiento,
        p_condiciones_pago,
        p_observaciones,
        NOW()
    );

END;
$$;