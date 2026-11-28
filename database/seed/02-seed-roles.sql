-- ============================================================================
-- SEED: seguridad.roles
-- ============================================================================

INSERT INTO seguridad.roles (codigo, nombre, descripcion, nivel_jerarquia, estado) VALUES
('ADSIS', 'Administrador del sistema', 'Administrador del sistema', 100, true),
('AC', 'Administrador Comercial', 'Acceso total a las funciones administrativas del sistema comercial.', 10, true),
('ASC', 'Asesor Comercial', 'Acceso únicamente a los procesos comerciales asignados.', 50, true);