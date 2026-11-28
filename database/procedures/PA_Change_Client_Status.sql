CREATE OR REPLACE PROCEDURE comercial.PA_Change_Client_Status(
	p_id_cliente int,
	p_nueva_etapa etapa_cliente_enum
)
LANGUAGE plpgsql
AS
$$
BEGIN
	--Validación si el cliente existe
	IF NOT EXISTS (
	select 1 from comercial.clientes where id_cliente = p_id_cliente
	) then
	raise exception 'No existe el cliente con el id %', p_id_cliente;
	end if;


	update comercial.clientes
	set etapa_cliente = p_nueva_etapa,
		fecha_actualizacion = now()
	where id_cliente = p_id_cliente;

END;
$$;
