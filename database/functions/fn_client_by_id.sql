-- Function: comercial.FT_Client_By_Id
-- Extracted from 02-funciones-triggers.sql.

CREATE OR REPLACE FUNCTION comercial.FT_Client_By_Id(
    p_id_cliente INT
)
RETURNS TABLE (
    id_cliente                   INT,
    tipo_persona                 tipo_persona_enum,
    tipo_documento               VARCHAR,
    numero_documento             VARCHAR,
    digito_verificacion          VARCHAR,
    nombre_cliente               VARCHAR,
    correo                       VARCHAR,
    telefono                     VARCHAR,
    direccion                    VARCHAR,
    ubicacion                    VARCHAR,
    id_responsable               INT,
    responsable                  VARCHAR,
    acepta_habeas_data           BOOLEAN,
    fecha_aceptacion_habeas_data TIMESTAMP,
    etapa_cliente                etapa_cliente_enum,
    fecha_creacion               TIMESTAMP,
    fecha_actualizacion          TIMESTAMP
)
LANGUAGE plpgsql
STABLE
AS
$$
BEGIN
    IF NOT comercial.FT_Client_Exists(p_id_cliente) THEN
        RAISE EXCEPTION 'No existe el cliente con el id %', p_id_cliente;
    END IF;

    RETURN QUERY
    SELECT
        c.id_cliente,
        c.tipo_persona,
        td.nombre::VARCHAR,
        c.numero_documento,
        c.digito_verificacion,
        (CASE
            WHEN c.tipo_persona = 'JURIDICA' THEN c.razon_social
            ELSE concat_ws(' ', c.nombres, c.apellidos)
         END)::VARCHAR,
        c.correo,
        c.telefono,
        c.direccion,
        ub.nombre::VARCHAR,
        c.id_responsable,
        u.nombres::VARCHAR,
        c.acepta_habeas_data,
        c.fecha_aceptacion_habeas_data,
        c.etapa_cliente,
        c.fecha_creacion,
        c.fecha_actualizacion
    FROM comercial.clientes c
    JOIN seguridad.catalogos_generales td ON td.id_catalogo = c.id_tipo_documento
    LEFT JOIN seguridad.catalogos_generales ub ON ub.id_catalogo = c.id_ubicacion
    LEFT JOIN seguridad.usuarios u ON u.id_usuario = c.id_responsable
    WHERE c.id_cliente = p_id_cliente;
END;
$$;
