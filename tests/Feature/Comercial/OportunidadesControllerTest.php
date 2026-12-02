<?php

use App\Exports\Comercial\OportunidadesExport;
use App\Http\Middleware\SetPostgresSessionContext;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

function prepararTablasOportunidadesControllerTest(): void
{
    $attachedDatabaseNames = array_column(DB::select('PRAGMA database_list'), 'name');
    if (! in_array('comercial', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS comercial");
    }
    if (! in_array('seguridad', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS seguridad");
    }

    Schema::dropIfExists('comercial.oportunidades');
    Schema::dropIfExists('comercial.clientes');
    Schema::dropIfExists('seguridad.usuarios');

    Schema::create('seguridad.usuarios', function (Blueprint $table): void {
        $table->increments('id_usuario');
        $table->string('nombres');
        $table->string('estado');
    });

    Schema::create('comercial.clientes', function (Blueprint $table): void {
        $table->increments('id_cliente');
        $table->string('tipo_persona')->default('NATURAL');
        $table->string('numero_documento')->default('000');
        $table->string('nombres')->nullable();
        $table->string('apellidos')->nullable();
        $table->string('razon_social')->nullable();
        $table->string('correo')->default('cliente@example.test');
        $table->string('etapa_cliente')->default('PROSPECTO');
    });

    Schema::create('comercial.oportunidades', function (Blueprint $table): void {
        $table->increments('id_oportunidad');
        $table->unsignedInteger('id_cliente');
        $table->unsignedInteger('id_vendedor');
        $table->string('etapa');
        $table->string('origen', 20)->nullable();
        $table->decimal('valor_estimado', 15, 2)->default(0);
        $table->date('fecha_cierre_estimada')->nullable();
        $table->date('fecha_cierre')->nullable();
        $table->string('motivo_perdida', 150)->nullable();
        $table->timestamp('fecha_creacion')->nullable();
        $table->string('observaciones', 255)->nullable();
        $table->timestamp('fecha_actualizacion')->nullable();
    });
}

test('requires authentication to edit opportunities', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

    $this->get(route('comercial.oportunidades.edit', 1))
        ->assertRedirect(route('login'));

    $this->put(route('comercial.oportunidades.update', 1))
        ->assertRedirect(route('login'));
});

test('renders the opportunity form and links the new opportunity button to it', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasOportunidadesControllerTest();

    DB::table('seguridad.usuarios')->insert([
        'id_usuario' => 1,
        'nombres' => 'Vendedor Uno',
        'estado' => 'ACTIVO',
    ]);
    DB::table('comercial.clientes')->insert([
        'id_cliente' => 1,
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->get(route('comercial.oportunidades.create'))
        ->assertOk()
        ->assertSee('Crear nueva oportunidad')
        ->assertSee('name="valor_estimado"', false)
        ->assertSee('name="etapa"', false)
        ->assertSee('name="id_cliente"', false)
        ->assertDontSee('name="porcentaje_impuesto"', false)
        ->assertDontSee('name="items[', false);

    $this->get(route('comercial.oportunidades.index'))
        ->assertOk()
        ->assertSee(route('comercial.oportunidades.exportar'), false)
        ->assertSee(
            '<a href="'.route('comercial.oportunidades.create').'" class="btn-primary" id="btn-nueva-oportunidad">',
            false,
        );
});

test('stores an opportunity and updates the stage summary', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasOportunidadesControllerTest();

    DB::table('seguridad.usuarios')->insert([
        'id_usuario' => 1,
        'nombres' => 'Vendedor Uno',
        'estado' => 'ACTIVO',
    ]);
    DB::table('comercial.clientes')->insert([
        'id_cliente' => 1,
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->post(route('comercial.oportunidades.store'), [
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'etapa' => 'PROSPECCION',
        'origen' => 'REFERIDO',
        'valor_estimado' => 250000,
        'fecha_cierre_estimada' => now()->addDays(30)->toDateString(),
    ])
        ->assertRedirect(route('comercial.oportunidades.index'))
        ->assertSessionHas('status', 'Oportunidad registrada correctamente.');

    $this->assertDatabaseHas('comercial.oportunidades', [
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'etapa' => 'PROSPECCION',
        'valor_estimado' => 250000,
    ]);

    $this->get(route('comercial.oportunidades.index'))
        ->assertOk()
        ->assertSee('id="kpi-prospeccion">1', false)
        ->assertSee('id="kpi-negociacion">0', false)
        ->assertSee(route('comercial.oportunidades.edit', 1), false);
});

test('updates opportunity data and stage and keeps the record unchanged on invalid loss details', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasOportunidadesControllerTest();
    $this->travelTo(now()->startOfDay());

    DB::table('seguridad.usuarios')->insert([
        'id_usuario' => 1,
        'nombres' => 'Vendedor Uno',
        'estado' => 'ACTIVO',
    ]);
    DB::table('comercial.clientes')->insert([
        'id_cliente' => 1,
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
    ]);
    DB::table('comercial.oportunidades')->insert([
        'id_oportunidad' => 1,
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'etapa' => 'NEGOCIACION',
        'origen' => 'REFERIDO',
        'valor_estimado' => 250000,
        'fecha_cierre_estimada' => now()->subDay()->toDateString(),
        'fecha_creacion' => now()->subDays(10),
        'observaciones' => 'Seguimiento inicial',
    ]);
    DB::table('seguridad.usuarios')
        ->where('id_usuario', 1)
        ->update(['estado' => 'INACTIVO']);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $fechaCierreEstimada = now()->subDay()->toDateString();
    $fechaCierre = now()->toDateString();

    $this->get(route('comercial.oportunidades.edit', 1))
        ->assertOk()
        ->assertSee('Editar oportunidad')
        ->assertSee('value="'.$fechaCierreEstimada.'"', false)
        ->assertSee('value="NEGOCIACION" selected', false)
        ->assertSee('Seguimiento inicial');

    $datosActualizacion = [
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'etapa' => 'GANADA',
        'origen' => 'WEB',
        'valor_estimado' => 300000,
        'fecha_cierre_estimada' => $fechaCierreEstimada,
        'fecha_cierre' => $fechaCierre,
        'observaciones' => 'Cierre concretado',
    ];

    $this->put(route('comercial.oportunidades.update', 1), $datosActualizacion)
        ->assertRedirect(route('comercial.oportunidades.index'))
        ->assertSessionHas('status', 'Oportunidad actualizada correctamente.');

    $this->assertDatabaseHas('comercial.oportunidades', [
        'id_oportunidad' => 1,
        'etapa' => 'GANADA',
        'origen' => 'WEB',
        'valor_estimado' => 300000,
        'fecha_cierre_estimada' => $fechaCierreEstimada,
        'motivo_perdida' => null,
        'observaciones' => 'Cierre concretado',
    ]);
    expect(DB::table('comercial.oportunidades')
        ->where('id_oportunidad', 1)
        ->whereDate('fecha_cierre', $fechaCierre)
        ->exists())->toBeTrue();

    $this->from(route('comercial.oportunidades.edit', 1))
        ->put(route('comercial.oportunidades.update', 1), [
            ...$datosActualizacion,
            'etapa' => 'PERDIDA',
            'fecha_cierre' => $fechaCierre,
        ])
        ->assertRedirect(route('comercial.oportunidades.edit', 1))
        ->assertSessionHasErrors('motivo_perdida');

    $this->assertDatabaseHas('comercial.oportunidades', [
        'id_oportunidad' => 1,
        'etapa' => 'GANADA',
        'observaciones' => 'Cierre concretado',
    ]);
});

test('requires a closing date and loss reason for a lost opportunity', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasOportunidadesControllerTest();

    DB::table('seguridad.usuarios')->insert([
        'id_usuario' => 1,
        'nombres' => 'Vendedor Uno',
        'estado' => 'ACTIVO',
    ]);
    DB::table('comercial.clientes')->insert([
        'id_cliente' => 1,
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->from(route('comercial.oportunidades.index'))
        ->post(route('comercial.oportunidades.store'), [
            'id_cliente' => 1,
            'id_vendedor' => 1,
            'etapa' => 'PERDIDA',
            'valor_estimado' => 250000,
        ])
        ->assertRedirect(route('comercial.oportunidades.index'))
        ->assertSessionHasErrors(['fecha_cierre', 'motivo_perdida']);

    $this->assertDatabaseCount('comercial.oportunidades', 0);
});

test('exports opportunities with their customer and salesperson data', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasOportunidadesControllerTest();

    DB::table('seguridad.usuarios')->insert([
        'id_usuario' => 1,
        'nombres' => 'Vendedor Uno',
        'estado' => 'ACTIVO',
    ]);
    DB::table('comercial.clientes')->insert([
        'id_cliente' => 1,
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
    ]);
    DB::table('comercial.oportunidades')->insert([
        'id_oportunidad' => 1,
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'etapa' => 'PROSPECCION',
        'origen' => 'REFERIDO',
        'valor_estimado' => 250000,
        'fecha_creacion' => now(),
        'observaciones' => 'Seguimiento inicial',
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);
    Excel::fake();

    $nombreArchivo = 'oportunidades_'.now()->format('Ymd_His').'.xlsx';

    $this->get(route('comercial.oportunidades.exportar'))
        ->assertOk();

    Excel::assertDownloaded($nombreArchivo, function (OportunidadesExport $export): bool {
        $oportunidades = $export->query()->get();
        $fila = $export->map($oportunidades->first());

        expect($oportunidades)->toHaveCount(1)
            ->and($fila[1])->toBe('Ada Lovelace')
            ->and($fila[2])->toBe('Vendedor Uno')
            ->and($fila[3])->toBe('Prospección');

        return true;
    });
});
