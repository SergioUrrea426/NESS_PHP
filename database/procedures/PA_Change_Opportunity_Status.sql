CREATE OR REPLACE PROCEDURE comercial.PA_Change_Opportunity_Status(
	p_id_oportunidad int,
	p_id_cliente int, 
	p_nueva_etapa etapa_oportunidad_enum
)
LANGUAGE plpgsql
AS
$$
BEGIN
	if not exists(
		select 1 from comercial.oportunidades where id_oportunidad = p_id_oportunidad
	)then
	raise exception 'El id % de la oportunidad no existe ',p_id_oportunidad ;
	end if;
	
	if not exists(
		select 1 from comercial.clientes where id_cliente = p_id_cliente
	)then
	raise exception 'El cliente con el id % no existe', p_id_cliente;
	end if ;

	update comercial.oportunidades
		set 
			etapa = p_nueva_etapa,
			fecha_actualizacion = now()
	where id_oportunidad = p_id_oportunidad;

	
END;
$$;


