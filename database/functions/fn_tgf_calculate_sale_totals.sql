-- Function: comercial.TGF_Calculate_Sale_Totals
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.TGF_Calculate_Sale_Totals()
RETURNS TRIGGER
LANGUAGE plpgsql
AS
$$
DECLARE
    v_ids    INT[];
    v_id     INT;
    v_estado estado_venta_enum;
BEGIN
    -- Ventas afectadas (un UPDATE puede mover una línea de una venta a otra)
    IF TG_OP = 'DELETE' THEN
        v_ids := ARRAY[OLD.id_venta];
    ELSIF TG_OP = 'UPDATE' AND NEW.id_venta <> OLD.id_venta THEN
        v_ids := ARRAY[OLD.id_venta, NEW.id_venta];
    ELSE
        v_ids := ARRAY[NEW.id_venta];
    END IF;

    FOREACH v_id IN ARRAY v_ids LOOP

        SELECT estado
        INTO v_estado
        FROM comercial.ventas
        WHERE id_venta = v_id;

        -- Si la venta ya no existe (borrado en cascada) no hay nada que recalcular
        IF NOT FOUND THEN
            CONTINUE;
        END IF;

        IF v_estado <> 'COTIZACION' THEN
            RAISE EXCEPTION
            'No se puede modificar el detalle de la venta % porque está en estado %.',
            v_id, v_estado;
        END IF;

        UPDATE comercial.ventas v
        SET subtotal            = t.subtotal,
            descuento_total     = t.descuento,
            impuesto_total      = t.impuesto,
            total               = t.subtotal - t.descuento + t.impuesto,
            fecha_actualizacion = now()
        FROM (
            SELECT
                COALESCE(SUM(b.bruto), 0)     AS subtotal,
                COALESCE(SUM(x.descuento), 0) AS descuento,
                COALESCE(SUM(i.impuesto), 0)  AS impuesto
            FROM comercial.detalle_venta d
            CROSS JOIN LATERAL (
                SELECT ROUND(d.cantidad * d.precio_unitario, 2) AS bruto
            ) b
            CROSS JOIN LATERAL (
                SELECT ROUND(b.bruto * COALESCE(d.porcentaje_descuento, 0) / 100, 2) AS descuento
            ) x
            CROSS JOIN LATERAL (
                SELECT ROUND((b.bruto - x.descuento) * COALESCE(d.porcentaje_impuesto, 0) / 100, 2) AS impuesto
            ) i
            WHERE d.id_venta = v_id
        ) t
        WHERE v.id_venta = v_id;

    END LOOP;

    RETURN NULL;  -- trigger AFTER: el valor de retorno se ignora
END;
$$;
