# Dependencias del frontend

Este proyecto usa React con TypeScript sobre Inertia.js y Laravel. Los
archivos principales del frontend estan en `resources/js/`; los estilos estan
en `resources/css/`.

El administrador de paquetes es npm, porque el proyecto incluye
`package-lock.json`. Las dependencias de Node se deben instalar desde la raiz
del proyecto, donde se encuentran `package.json` y `package-lock.json`.

## Requisitos

- Node.js 22.18 o superior, o Node.js 24.11 o superior.
- npm incluido con Node.js.
- PHP 8.4.1 o superior y Composer 2.

Comprueba las instalaciones:

```powershell
node --version
npm --version
```

## Instalacion completa

Para una instalacion limpia y reproducible:

```powershell
npm ci
```

Si vas a agregar o actualizar dependencias manualmente:

```powershell
npm install
```

No ejecutes `npm ci` despues de modificar `package.json` hasta haber actualizado
el lock con `npm install`.

## Dependencias principales

### Base React y TypeScript

| Dependencia | Version | Uso |
|---|---:|---|
| `react` | `^19.2.0` | Biblioteca principal de interfaces. |
| `react-dom` | `^19.2.0` | Renderizado de React en el navegador. |
| `typescript` | `^5.7.2` | Tipado y compilacion de archivos `.ts` y `.tsx`. |
| `@types/react` | `^19.2.0` | Tipos TypeScript para React. |
| `@types/react-dom` | `^19.2.0` | Tipos TypeScript para React DOM. |

### Integracion con Laravel e Inertia

| Dependencia | Version | Uso |
|---|---:|---|
| `@inertiajs/react` | `^3.0.0` | Conecta React con Laravel sin crear una SPA independiente. |
| `@inertiajs/vite` | `^3.0.0` | Integracion de Inertia con el proceso de Vite. |
| `laravel-vite-plugin` | `^3.0.0` | Gestiona entradas de assets y actualizacion automatica con Laravel. |
| `@laravel/vite-plugin-wayfinder` | `^0.1.3` | Genera funciones y tipos TypeScript para rutas Laravel. |
| `@laravel/passkeys` | `^0.2.0` | Componentes o utilidades de passkeys usadas por la integracion frontend. |
| `@laravel/multiplex` | `^0.4.1` | Dependencia opcional de integracion avanzada con Laravel. |

El equivalente PHP para Wayfinder e Inertia debe estar instalado con Composer:

```powershell
composer install
```

Los paquetes PHP relacionados son `inertiajs/inertia-laravel` y
`laravel/wayfinder`, definidos en `composer.json`.

### Estilos e interfaz

| Dependencia | Version | Uso |
|---|---:|---|
| `tailwindcss` | `^4.0.0` | Framework principal de estilos. |
| `@tailwindcss/vite` | `^4.1.11` | Procesa Tailwind dentro de Vite. |
| `tw-animate-css` | `^1.4.0` | Utilidades de animacion compatibles con Tailwind. |
| `tailwind-merge` | `^3.0.1` | Combina clases Tailwind sin conflictos. |
| `clsx` | `^2.1.1` | Construye nombres de clase de forma condicionada. |
| `class-variance-authority` | `^0.7.1` | Define variantes de componentes como botones y badges. |
| `@fortawesome/fontawesome-free` | `^7.3.1` | Sirve localmente los iconos Font Awesome usados en autenticacion. |
| `lucide` | `^1.84.0` | Renderiza localmente los iconos `data-lucide` de las vistas Blade. |
| `lucide-react` | `^0.475.0` | Iconos SVG para React. |
| `sonner` | `^2.0.0` | Notificaciones tipo toast. |
| `input-otp` | `^1.4.2` | Entrada de codigos OTP. |

### Componentes Radix UI

El proyecto utiliza primitivas accesibles de Radix UI para los componentes
interiores y menus.

| Dependencia | Version |
|---|---:|
| `@radix-ui/react-avatar` | `^1.1.3` |
| `@radix-ui/react-checkbox` | `^1.1.4` |
| `@radix-ui/react-collapsible` | `^1.1.3` |
| `@radix-ui/react-dialog` | `^1.1.6` |
| `@radix-ui/react-dropdown-menu` | `^2.1.6` |
| `@radix-ui/react-label` | `^2.1.2` |
| `@radix-ui/react-navigation-menu` | `^1.2.5` |
| `@radix-ui/react-select` | `^2.1.6` |
| `@radix-ui/react-separator` | `^1.1.2` |
| `@radix-ui/react-slot` | `^1.2.3` |
| `@radix-ui/react-toggle` | `^1.1.2` |
| `@radix-ui/react-toggle-group` | `^1.1.2` |
| `@radix-ui/react-tooltip` | `^1.1.8` |

## Herramientas de desarrollo y compilacion

| Dependencia | Version | Uso |
|---|---:|---|
| `vite-plus` | `1.4.0` | CLI principal para desarrollo, compilacion y comprobaciones. |
| `vite` | `npm:@voidzero-dev/vite-plus-core@1.4.0` | Motor de Vite usado mediante el alias configurado en el proyecto. |
| `@vitejs/plugin-react` | `^6.1.1` | Soporte JSX y React en Vite. |
| `babel-plugin-react-compiler` | `^1.0.0` | Habilita optimizaciones del compilador de React. |
| `@rolldown/plugin-babel` | `^0.2.3` | Integracion de presets Babel en la compilacion. |
| `@types/node` | `^22.13.5` | Tipos TypeScript para APIs de Node.js usadas por la configuracion. |
| `concurrently` | `^10.0.3` | Permite ejecutar varios procesos de desarrollo de forma simultanea. |

## Dependencias opcionales por plataforma

`package.json` declara paquetes nativos opcionales para Linux y Windows:

- Rollup: `@rollup/rollup-linux-x64-gnu`,
  `@rollup/rollup-win32-x64-msvc`.
- Tailwind Oxide: `@tailwindcss/oxide-linux-x64-gnu`,
  `@tailwindcss/oxide-win32-x64-msvc`.
- Lightning CSS: `lightningcss-linux-x64-gnu`,
  `lightningcss-win32-x64-msvc`.

No se instalan manualmente. npm selecciona el paquete compatible con el
sistema operativo y la arquitectura al ejecutar `npm ci` o `npm install`.

## Scripts disponibles

Ejecuta estos comandos desde la raiz del proyecto:

| Comando | Funcion |
|---|---|
| `npm run dev` | Inicia el servidor de desarrollo de Vite y observa cambios. |
| `npm run build` | Genera los assets optimizados para produccion. |
| `npm run build:ssr` | Compila tambien el servidor SSR. |
| `npm run check` | Ejecuta las comprobaciones configuradas por Vite Plus. |
| `npm run check:fix` | Ejecuta las comprobaciones y aplica correcciones cuando sea posible. |
| `npm run types:check` | Ejecuta el compilador TypeScript sin generar archivos. |

Ejemplo:

```powershell
npm run dev
npm run types:check
npm run build
```

## Instalacion desde cero

En Windows, PowerShell y desde la carpeta del proyecto:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

Para desarrollar con recarga automatica, abre dos terminales:

```powershell
# Terminal 1
php artisan serve
```

```powershell
# Terminal 2
npm run dev
```

## Actualizar una dependencia

Instala una dependencia de produccion:

```powershell
npm install nombre-del-paquete
```

Instala una herramienta solo necesaria durante el desarrollo:

```powershell
npm install --save-dev nombre-del-paquete
```

Ejemplo:

```powershell
npm install lucide-react
npm install --save-dev @types/node
```

No olvides confirmar los cambios en `package.json` y `package-lock.json`.

## Verificar dependencias con problemas

Para revisar vulnerabilidades conocidas en las dependencias npm:

```powershell
npm audit
```

Para intentar aplicar las correcciones compatibles:

```powershell
npm audit fix
```
