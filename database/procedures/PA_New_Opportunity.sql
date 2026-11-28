CREATE OR REPLACE PROCEDURE comercial.PA_New_Opportunity(
    p_id_cliente INT,
    p_id_vendedor INT,
    p_etapa etapa_oportunidad_enum,
    p_origen VARCHAR(20),
    p_valor_estimado NUMERIC(15,2),
    p_fecha_cierre_estimada DATE,
    p_observaciones VARCHAR(255)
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

    -- Validación si el vendedor existe
    IF NOT EXISTS (
        SELECT 1
        FROM seguridad.usuarios
        WHERE id_usuario = p_id_vendedor
    ) THEN
        RAISE EXCEPTION 'El vendedor con el id % no existe.', p_id_vendedor;
    END IF;

    -- Validar que el valor estimado sea mayor a cero
    IF p_valor_estimado <= 0 THEN
        RAISE EXCEPTION 'El valor estimado debe ser mayor que cero.';
    END IF;

    -- Validar que la fecha de cierre estimada no sea anterior a la fecha actual
    IF p_fecha_cierre_estimada < CURRENT_DATE THEN
        RAISE EXCEPTION 'La fecha de cierre estimada no puede ser menor a la fecha actual.';
    END IF;

    INSERT INTO comercial.oportunidades(
        id_cliente,
        id_vendedor,
        etapa,
        origen,
        valor_estimado,
        fecha_cierre_estimada,
        observaciones,
        fecha_actualizacion
    )
    VALUES(
        p_id_cliente,
        p_id_vendedor,
        p_etapa,
        p_origen,
        p_valor_estimado,
        p_fecha_cierre_estimada,
        p_observaciones,
        NOW()
    );

END;
$$;


