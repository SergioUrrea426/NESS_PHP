-- ============================================================================
-- SEED: seguridad.usuarios
-- Cuenta administrativa inicial; la contraseña requiere cambio.
-- ============================================================================

INSERT INTO seguridad.usuarios (
    id_rol,
    nombres,
    username,
    email,
    password_hash,
    telefono,
    estado,
    activo_2fa,
    requiere_cambio_password
)
SELECT
    roles.id_rol,
    'Administrador Sistema NESS',
    'admin.ness',
    'admin@nesssoft.local',
    '$argon2id$v=19$m=65536,t=4,p=1$eTBnYWttQS5RRnZEU0YzZw$YFwDytTb6Wbu16419A9bjL0Vi1k1kKHUIfOI7ScSFuY',
    '573001234567',
    'ACTIVO',
    FALSE,
    TRUE
FROM seguridad.roles AS roles
WHERE roles.codigo = 'ADSIS'
ON CONFLICT (username) DO NOTHING;