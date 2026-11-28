# Instalacion del proyecto

Esta guia cubre macOS y Windows. Ejecuta los comandos desde la carpeta del
proyecto, donde se encuentran `composer.json` y `package.json`.

## Requisitos

- Git.
- PHP 8.4.1 o superior y Composer 2.
- Node.js 22.18 o superior (o 24.11 o superior) y npm.
- Para PostgreSQL: Docker Desktop y la extension `pdo_pgsql` de PHP.

## Obtener el codigo

Clona el repositorio y entra en su carpeta:

```bash
git clone <URL_DEL_REPOSITORIO>
cd <CARPETA_DEL_REPOSITORIO>
```

En Windows tambien puedes ejecutar estos comandos desde PowerShell.

## Configuracion comun

Instala las dependencias PHP y crea tu archivo de entorno local.

macOS:

```bash
composer install
cp .env.example .env
```

Windows (PowerShell):

```powershell
composer install
Copy-Item .env.example .env
```

No compartas ni subas `.env`; contiene configuracion local y puede incluir
secretos. `.env.example` es la plantilla que si debe versionarse.

## PostgreSQL con Docker

El proyecto usa PostgreSQL 15. Asegurate de tener `pdo_pgsql` habilitada en PHP.
Configura un valor local en `DB_PASSWORD` en `.env`; no uses credenciales de
desarrollo en produccion.

Inicia la base de datos:

```bash
docker compose up -d db
```

En `.env`, configura la conexion local que corresponde a `docker-compose.yml`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ness_soft_php
DB_USERNAME=ness_soft_php
DB_PASSWORD=change-me-local
```

Compose ejecuta el esquema y las funciones de seguridad al crear la base de
datos por primera vez. Si el directorio de datos ya existia, aplica los
scripts SQL manualmente con `psql`; Compose no vuelve a ejecutarlos. Despues
ejecuta:

```bash
php artisan key:generate
php artisan migrate
npm ci
npm run build
```

Para crear el administrador inicial, configura `NESS_ADMIN_PASSWORD` (minimo
16 caracteres, mayusculas, minusculas, numeros y simbolos) y
`NESS_ADMIN_PHONE` en `.env`, y ejecuta `php artisan db:seed`. El seeder no
sobrescribe la cuenta si ya existe. `NESS_WHATSAPP_DRIVER=log` solo debe usarse
en local; los codigos OTP se registran en `storage/logs/laravel.log`.
El 2FA de la aplicacion se entrega por WhatsApp; TOTP, passkeys y verificacion
de correo Fortify estan desactivados porque no corresponden al modelo activo.
La recuperacion de contrasena sigue habilitada y actualiza `password_hash`.

Los datos locales se guardan en `data/` y no se suben al repositorio.

## Iniciar la aplicacion

Abre dos terminales en la carpeta del proyecto. En la primera:

```bash
php artisan serve
```

En la segunda:

```bash
npm run dev
```

Abre <http://127.0.0.1:8000> en el navegador. Para ejecutar las pruebas:

```bash
php artisan test
```
