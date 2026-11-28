-- Function: comercial.TGF_Update_Sale_Balance
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Update_Sale_Balance()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
DECLARE
    v_ids    INT[];
    v_id     INT;
    v_estado estado_venta_enum;
    v_total  NUMERIC(15,2);
    v_saldo  NUMERIC(15,2);
BEGIN
    IF TG_OP = 'DELETE' THEN
        v_ids := ARRAY[OLD.id_venta];
    ELSIF TG_OP = 'UPDATE' AND NEW.id_venta <> OLD.id_venta THEN
        v_ids := ARRAY[OLD.id_venta, NEW.id_venta];
    ELSE
        v_ids := ARRAY[NEW.id_venta];
    END IF;

    FOREACH v_id IN ARRAY v_ids LOOP

        SELECT estado, total
        INTO v_estado, v_total
        FROM comercial.ventas
        WHERE id_venta = v_id;

        IF NOT FOUND THEN
            CONTINUE;
        END IF;

        v_saldo := comercial.FT_Remaining_Balance(v_id);

        -- Validaciones solo sobre la venta que recibe el pago
        IF TG_OP <> 'DELETE' AND v_id = NEW.id_venta THEN

            IF v_estado NOT IN ('CONFIRMADA', 'FACTURADA') THEN
                RAISE EXCEPTION
                'No se pueden registrar pagos en la venta % porque está en estado %.',
                v_id, v_estado;
            END IF;

            IF v_saldo < 0 THEN
                RAISE EXCEPTION
                'El pago supera el saldo de la venta %. Exceso: %.',
                v_id, ABS(v_saldo);
            END IF;

        END IF;

        UPDATE comercial.ventas
        SET fecha_actualizacion = now()
        WHERE id_venta = v_id;

        -- Venta totalmente recaudada -> se liberan las comisiones
        IF v_saldo <= 0 AND v_total > 0 THEN
            UPDATE comercial.comisiones
            SET estado     = 'PAGADA',
                fecha_pago = now()
            WHERE id_venta = v_id
              AND estado   = 'PENDIENTE';
        END IF;

    END LOOP;

    RETURN NULL;
END;
$$;
