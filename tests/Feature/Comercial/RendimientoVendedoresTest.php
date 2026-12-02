<?php

use App\Exports\Comercial\RendimientoVendedoresExport;
use App\Http\Middleware\CheckSessionTimeout;
use App\Http\Middleware\SetPostgresSessionContext;
use App\Models\Seguridad\Rol;
use App\Models\Seguridad\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

function prepararTablasRendimientoVendedoresTest(): void
{
    $attachedDatabaseNames = array_column(DB::select('PRAGMA database_list'), 'name');
    foreach (['comercial', 'seguridad'] as $schema) {
        if (! in_array($schema, $attachedDatabaseNames, true)) {
            DB::statement("ATTACH DATABASE ':memory:' AS {$schema}");
        }
    }

    foreach ([
        'comercial.comisiones',
        'comercial.oportunidades',
        'comercial.ventas',
        'seguridad.usuarios',
        'seguridad.roles',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('seguridad.roles', function (Blueprint $table): void {
        $table->increments('id_rol');
        $table->string('codigo');
        $table->string('nombre');
    });

    Schema::create('seguridad.usuarios', function (Blueprint $table): void {
        $table->increments('id_usuario');
        $table->unsignedInteger('id_rol');
        $table->string('nombres');
        $table->string('username');
        $table->string('estado');
        $table->timestamp('fecha_creacion')->nullable();
    });

    Schema::create('comercial.ventas', function (Blueprint $table): void {
        $table->increments('id_venta');
        $table->unsignedInteger('id_vendedor');
        $table->string('estado');
        $table->decimal('total', 15, 2);
        $table->timestamp('fecha_creacion')->nullable();
    });

    Schema::create('comercial.oportunidades', function (Blueprint $table): void {
        $table->increments('id_oportunidad');
        $table->unsignedInteger('id_vendedor');
        $table->string('etapa');
        $table->decimal('valor_estimado', 15, 2);
        $table->timestamp('fecha_creacion')->nullable();
    });

    Schema::create('comercial.comisiones', function (Blueprint $table): void {
        $table->increments('id_comision');
        $table->unsignedInteger('id_vendedor');
        $table->decimal('valor_comision', 15, 2)->nullable();
        $table->string('estado')->nullable();
        $table->timestamp('fecha_creacion')->nullable();
    });
}

function usuarioConRolParaRendimientoTest(string $codigo, int $id = 999): Usuario
{
    $usuario = new Usuario;
    $usuario->setAttribute('id_usuario', $id);

    $rol = new Rol;
    $rol->setAttribute('codigo', $codigo);
    $usuario->setRelation('rol', $rol);

    return $usuario;
}

test('ASC and ADSIS can view the historical ranking for sellers across all roles', function () {
    prepararTablasRendimientoVendedoresTest();

    DB::table('seguridad.roles')->insert([
        ['id_rol' => 1, 'codigo' => 'ASC', 'nombre' => 'Asesor Comercial'],
        ['id_rol' => 2, 'codigo' => 'ADSIS', 'nombre' => 'Administrador del sistema'],
        ['id_rol' => 3, 'codigo' => 'AC', 'nombre' => 'Administrador Comercial'],
    ]);

    DB::table('seguridad.usuarios')->insert([
        ['id_usuario' => 10, 'id_rol' => 1, 'nombres' => 'Ana Vendedora', 'username' => 'ana', 'estado' => 'ACTIVO'],
        ['id_usuario' => 20, 'id_rol' => 2, 'nombres' => 'Beto Analista', 'username' => 'beto', 'estado' => 'INACTIVO'],
        ['id_usuario' => 30, 'id_rol' => 1, 'nombres' => 'Cero Ventas', 'username' => 'cero', 'estado' => 'ACTIVO'],
        ['id_usuario' => 40, 'id_rol' => 3, 'nombres' => 'Solo AC', 'username' => 'ac', 'estado' => 'ACTIVO'],
    ]);

    DB::table('comercial.ventas')->insert([
        ['id_venta' => 1, 'id_vendedor' => 10, 'estado' => 'CONFIRMADA', 'total' => 200000],
        ['id_venta' => 2, 'id_vendedor' => 10, 'estado' => 'FACTURADA', 'total' => 300000],
        ['id_venta' => 3, 'id_vendedor' => 10, 'estado' => 'COTIZACION', 'total' => 900000],
        ['id_venta' => 4, 'id_vendedor' => 20, 'estado' => 'CONFIRMADA', 'total' => 100000],
    ]);

    DB::table('comercial.oportunidades')->insert([
        ['id_oportunidad' => 1, 'id_vendedor' => 10, 'etapa' => 'GANADA', 'valor_estimado' => 200000],
        ['id_oportunidad' => 2, 'id_vendedor' => 10, 'etapa' => 'PERDIDA', 'valor_estimado' => 100000],
        ['id_oportunidad' => 3, 'id_vendedor' => 10, 'etapa' => 'PROSPECCION', 'valor_estimado' => 500000],
        ['id_oportunidad' => 4, 'id_vendedor' => 10, 'etapa' => 'NEGOCIACION', 'valor_estimado' => 300000],
        ['id_oportunidad' => 5, 'id_vendedor' => 20, 'etapa' => 'GANADA', 'valor_estimado' => 100000],
    ]);

    DB::table('comercial.comisiones')->insert([
        ['id_comision' => 1, 'id_vendedor' => 10, 'valor_comision' => 13000, 'estado' => 'PAGADA'],
        ['id_comision' => 2, 'id_vendedor' => 10, 'valor_comision' => 7000, 'estado' => 'PENDIENTE'],
        ['id_comision' => 3, 'id_vendedor' => 20, 'valor_comision' => 3000, 'estado' => 'PENDIENTE'],
    ]);

    $this->withoutMiddleware([CheckSessionTimeout::class, SetPostgresSessionContext::class])
        ->actingAs(usuarioConRolParaRendimientoTest('ADSIS'))
        ->get(route('comercial.rendimiento.index'))
        ->assertOk()
        ->assertSee('Ranking histórico')
        ->assertSee('Análisis comercial')
        ->assertSee('href="#icon-scale"', false)
        ->assertSee('Ciberseguridad')
        ->assertSee('Usuarios y roles')
        ->assertDontSee('DESARROLLADO POR NESS TEAM')
        ->assertSee('Ana Vendedora')
        ->assertSee('Beto Analista')
        ->assertSee('Cero Ventas')
        ->assertSee('Solo AC')
        ->assertSee('Ingresos por vendedor')
        ->assertSee('Pipeline abierto por etapa')
        ->assertSee('$ 600.000')
        ->assertSee('$ 800.000')
        ->assertSee('$ 23.000')
        ->assertSee('1 / 1')
        ->assertSee('66,7%')
        ->assertSee('50,0%')
        ->assertSee('INACTIVO')
        ->assertViewHas('vendedores', fn (array $vendedores): bool => array_column($vendedores, 'username')
            === ['ana', 'beto', 'cero', 'ac']);
});

test('only AC and ADSIS have the commercial performance ability', function () {
    expect(Gate::forUser(usuarioConRolParaRendimientoTest('ASC'))->allows('ver-rendimiento-comercial'))->toBeFalse()
        ->and(Gate::forUser(usuarioConRolParaRendimientoTest('ADSIS'))->allows('ver-rendimiento-comercial'))->toBeTrue()
        ->and(Gate::forUser(usuarioConRolParaRendimientoTest('AC'))->allows('ver-rendimiento-comercial'))->toBeTrue();
});

test('cybersecurity sidebar only shows the requested main sections', function () {
    $this->actingAs(usuarioConRolParaRendimientoTest('ADSIS'));

    $html = view('seguridad.ciberseguridad.index', [
        'eventos' => collect(),
        'usuariosRiesgo' => collect(),
        'kpis' => [
            'eventos_hoy' => 0,
            'alertas_altas' => 0,
            'cuentas_bloqueadas' => 0,
            'usuarios_con_2fa' => 0,
        ],
        'filtros' => [],
    ])->render();

    preg_match('/<nav class="soc-menu">(.*?)<\/nav>/s', $html, $menu);

    expect($menu[1] ?? '')->toContain('Panel General')
        ->toContain('Análisis comercial')
        ->toContain('Usuarios y roles')
        ->toContain('Ciberseguridad');
    expect($menu[1] ?? '')->not->toContain('Clientes')
        ->not->toContain('Productos')
        ->not->toContain('Cotizaciones')
        ->not->toContain('Oportunidades');
});

test('AC can access the commercial performance dashboard', function () {
    prepararTablasRendimientoVendedoresTest();

    $this->withoutMiddleware([CheckSessionTimeout::class, SetPostgresSessionContext::class])
        ->actingAs(usuarioConRolParaRendimientoTest('AC'))
        ->get(route('comercial.rendimiento.index'))
        ->assertOk()
        ->assertSee('Ranking histórico')
        ->assertSee('href="'.route('comercial.rendimiento.index').'"', false);
});

test('ASC cannot access the commercial performance dashboard', function () {
    $this->withoutMiddleware([CheckSessionTimeout::class, SetPostgresSessionContext::class])
        ->actingAs(usuarioConRolParaRendimientoTest('ASC'))
        ->get(route('comercial.rendimiento.index'))
        ->assertForbidden();
});

test('date filters reject an end date earlier than the start date', function () {
    $this->withoutMiddleware([CheckSessionTimeout::class, SetPostgresSessionContext::class])
        ->actingAs(usuarioConRolParaRendimientoTest('ASC'))
        ->from(route('comercial.rendimiento.index'))
        ->get(route('comercial.rendimiento.index', [
            'desde' => '2026-02-01',
            'hasta' => '2026-01-31',
        ]))
        ->assertRedirect(route('comercial.rendimiento.index'))
        ->assertSessionHasErrors('hasta');
});

test('filters and Excel export use the same seller results', function () {
    prepararTablasRendimientoVendedoresTest();

    DB::table('seguridad.roles')->insert([
        ['id_rol' => 1, 'codigo' => 'ASC', 'nombre' => 'Asesor Comercial'],
        ['id_rol' => 2, 'codigo' => 'ADSIS', 'nombre' => 'Administrador del sistema'],
    ]);

    DB::table('seguridad.usuarios')->insert([
        ['id_usuario' => 10, 'id_rol' => 1, 'nombres' => 'Ana Vendedora', 'username' => 'ana', 'estado' => 'ACTIVO'],
        ['id_usuario' => 20, 'id_rol' => 2, 'nombres' => 'Beto Analista', 'username' => 'beto', 'estado' => 'INACTIVO'],
    ]);

    DB::table('comercial.ventas')->insert([
        ['id_venta' => 1, 'id_vendedor' => 10, 'estado' => 'CONFIRMADA', 'total' => 100, 'fecha_creacion' => '2026-01-10'],
        ['id_venta' => 2, 'id_vendedor' => 10, 'estado' => 'CONFIRMADA', 'total' => 500, 'fecha_creacion' => '2026-02-01'],
        ['id_venta' => 3, 'id_vendedor' => 20, 'estado' => 'CONFIRMADA', 'total' => 800, 'fecha_creacion' => '2026-01-12'],
    ]);

    DB::table('comercial.oportunidades')->insert([
        ['id_oportunidad' => 1, 'id_vendedor' => 10, 'etapa' => 'GANADA', 'valor_estimado' => 100, 'fecha_creacion' => '2026-01-10'],
        ['id_oportunidad' => 2, 'id_vendedor' => 10, 'etapa' => 'NEGOCIACION', 'valor_estimado' => 250, 'fecha_creacion' => '2026-01-10'],
        ['id_oportunidad' => 3, 'id_vendedor' => 20, 'etapa' => 'GANADA', 'valor_estimado' => 800, 'fecha_creacion' => '2026-01-12'],
    ]);

    DB::table('comercial.comisiones')->insert([
        ['id_comision' => 1, 'id_vendedor' => 10, 'valor_comision' => 10, 'estado' => 'PENDIENTE', 'fecha_creacion' => '2026-01-10'],
        ['id_comision' => 2, 'id_vendedor' => 20, 'valor_comision' => 80, 'estado' => 'PENDIENTE', 'fecha_creacion' => '2026-01-12'],
    ]);

    $filtros = [
        'buscar' => 'ana',
        'rol' => 'ASC',
        'estado_usuario' => 'ACTIVO',
        'desde' => '2026-01-01',
        'hasta' => '2026-01-31',
        'ordenar' => 'ventas',
        'direccion' => 'asc',
    ];

    $this->withoutMiddleware([CheckSessionTimeout::class, SetPostgresSessionContext::class])
        ->actingAs(usuarioConRolParaRendimientoTest('ASC'))
        ->get(route('comercial.rendimiento.index', $filtros))
        ->assertOk()
        ->assertSee('Ana Vendedora')
        ->assertSee('Análisis comercial')
        ->assertDontSee('Ciberseguridad')
        ->assertDontSee('Usuarios y roles')
        ->assertViewHas('vendedores', fn (array $vendedores): bool => count($vendedores) === 1
            && $vendedores[0]['username'] === 'ana')
        ->assertSee('$ 100')
        ->assertDontSee('$ 600');

    Excel::fake();
    $nombreArchivo = 'rendimiento_vendedores_'.now()->format('Ymd_His').'.xlsx';

    $this->get(route('comercial.rendimiento.exportar', $filtros))
        ->assertOk();

    Excel::assertDownloaded($nombreArchivo, function (RendimientoVendedoresExport $export): bool {
        $filas = $export->collection()->all();

        expect($filas)->toHaveCount(1)
            ->and($filas[0][1])->toBe('Ana Vendedora')
            ->and($filas[0][5])->toBe(1)
            ->and($filas[0][6])->toBe(100.0);

        return true;
    });
});

test('guests are redirected from the commercial performance dashboard', function () {
    $this->get(route('comercial.rendimiento.index'))
        ->assertRedirect(route('login'));
});
