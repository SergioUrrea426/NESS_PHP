<?php

use App\Http\Controllers\comercial\ClientesController;
use App\Http\Controllers\comercial\CotizacionesController;
use App\Http\Controllers\comercial\NuevaCotizacionController;
use App\Http\Controllers\comercial\OportunidadesController;
use App\Http\Controllers\Seguridad\AuthController;
use App\Http\Controllers\Seguridad\CiberseguridadController;
use App\Http\Controllers\Seguridad\RegistroController;
use App\Http\Controllers\Seguridad\TwoFactorController;
use App\Http\Controllers\Seguridad\UsuarioController;
use App\Http\Middleware\CheckSessionTimeout;
use App\Http\Middleware\EnsureRoleHierarchyAccess;
use App\Http\Middleware\SetPostgresSessionContext;
use App\Models\Seguridad\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;

Route::inertia('/', 'welcome')->name('home');

// Rutas públicas de autenticación, registro y 2FA WhatsApp
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');

    Route::get('/registro', [RegistroController::class, 'show'])->name('register.show');
    Route::post('/registro', [RegistroController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');

    Route::get('/2fa/whatsapp', [TwoFactorController::class, 'show'])->name('2fa.whatsapp.show');
    Route::post('/2fa/whatsapp/verificar', [TwoFactorController::class, 'verify'])
        ->middleware('throttle:2fa')
        ->name('2fa.whatsapp.verify');
    Route::post('/2fa/whatsapp/reenviar', [TwoFactorController::class, 'resend'])
        ->middleware('throttle:2fa')
        ->name('2fa.whatsapp.resend');
});

// Rutas autenticadas con inactividad y contexto PostgreSQL
Route::middleware(['auth', CheckSessionTimeout::class, SetPostgresSessionContext::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard con datos reales desde PostgreSQL
    Route::get('/dashboard', function () {
        $clientesTotal = Schema::hasTable('comercial.clientes')
            ? DB::table('comercial.clientes')->count()
            : 0;

        $cotizacionesTotal = Schema::hasTable('comercial.cotizaciones')
            ? DB::table('comercial.cotizaciones')->count()
            : 0;

        $oportunidadesTotal = Schema::hasTable('comercial.oportunidades')
            ? DB::table('comercial.oportunidades')->count()
            : 0;

        $ventasMes = 0;
        if (Schema::hasTable('comercial.cotizaciones')) {
            $ventasMes = (float) DB::table('comercial.cotizaciones')
                ->where('id_estado_cotizacion', 3)
                ->sum('total');
        }

        $kpis = [
            'clientes' => $clientesTotal,
            'cotizaciones' => $cotizacionesTotal,
            'oportunidades' => $oportunidadesTotal,
            'ventas' => $ventasMes,
            'usuarios_activos' => Usuario::where('estado', 'ACTIVO')->count(),
        ];

        return view('dashboard', compact('kpis'));
    })->name('dashboard');

    // Módulo comercial
    Route::get('/comercial/clientes/crear', [ClientesController::class, 'create'])
        ->name('comercial.clientes.create');
    Route::post('/comercial/clientes', [ClientesController::class, 'store'])
        ->name('comercial.clientes.store');
    Route::get('/comercial/clientes', [ClientesController::class, 'index'])
        ->name('comercial.clientes.index');
    Route::get('/comercial/oportunidades', [OportunidadesController::class, 'index'])
        ->name('comercial.oportunidades.index');
    Route::post('/comercial/oportunidades', [OportunidadesController::class, 'store'])
        ->name('comercial.oportunidades.store');
    Route::get('/comercial/cotizaciones', [CotizacionesController::class, 'index'])
        ->name('comercial.cotizaciones.index');
    Route::get('/comercial/cotizaciones/crear', [NuevaCotizacionController::class, 'create'])
        ->name('comercial.cotizaciones.create');
    Route::post('/comercial/cotizaciones', [NuevaCotizacionController::class, 'store'])
        ->name('comercial.cotizaciones.store');

    // Usuarios y roles conectados a PostgreSQL
    Route::prefix('seguridad/usuarios')
        ->name('seguridad.usuarios.')
        ->middleware(['can:gestionar-usuarios', EnsureRoleHierarchyAccess::class.':ADSIS,AC'])
        ->group(function () {
            Route::get('/', [UsuarioController::class, 'index'])->name('index');
            Route::post('/', [UsuarioController::class, 'store'])->name('store');
            Route::put('/{usuario}', [UsuarioController::class, 'update'])->name('update');
            Route::patch('/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('toggle-estado');
        });

    // Monitoreo de Seguridad y Ciberseguridad (solo ADSIS)
    Route::prefix('seguridad/ciberseguridad')
        ->name('seguridad.ciberseguridad.')
        ->middleware('can:ver-ciberseguridad')
        ->group(function () {
            Route::get('/exportar', [CiberseguridadController::class, 'exportar'])->name('exportar');
            Route::get('/', [CiberseguridadController::class, 'index'])->name('index');
        });
});

Route::prefix('comercial')->name('comercial.')->group(function () {
    Route::get('clientes', [ClientesController::class, 'index'])->name('clientes.index');
    Route::get('clientes/exportar', [ClientesController::class, 'exportar'])->name('clientes.exportar');
    // ...
});

require __DIR__.'/settings.php';
