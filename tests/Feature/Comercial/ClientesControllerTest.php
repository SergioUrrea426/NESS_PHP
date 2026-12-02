<?php

use App\Http\Middleware\SetPostgresSessionContext;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('requires authentication to open the customer directory', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

    $this->get(route('comercial.clientes.index'))
        ->assertRedirect(route('login'));

    $this->get(route('comercial.clientes.create'))
        ->assertRedirect(route('login'));

    $this->get(route('comercial.clientes.edit', 1))
        ->assertRedirect(route('login'));

    $this->put(route('comercial.clientes.update', 1))
        ->assertRedirect(route('login'));
});

test('renders filtered customer records and summary counts', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

    $attachedDatabaseNames = array_column(DB::select('PRAGMA database_list'), 'name');
    if (! in_array('comercial', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS comercial");
    }

    Schema::dropIfExists('comercial.clientes');

    Schema::create('comercial.clientes', function (Blueprint $table): void {
        $table->increments('id_cliente');
        $table->string('tipo_persona');
        $table->string('numero_documento');
        $table->string('nombres')->nullable();
        $table->string('apellidos')->nullable();
        $table->string('razon_social')->nullable();
        $table->string('correo');
        $table->string('telefono')->nullable();
        $table->integer('id_ubicacion')->nullable();
        $table->string('etapa_cliente');
        $table->timestamp('fecha_creacion')->nullable();
        $table->timestamp('fecha_actualizacion')->nullable();
    });

    DB::table('comercial.clientes')->insert([
        [
            'tipo_persona' => 'NATURAL',
            'numero_documento' => '123456789',
            'nombres' => 'Ada',
            'apellidos' => 'Lovelace',
            'razon_social' => null,
            'correo' => 'ada@example.test',
            'etapa_cliente' => 'PROSPECTO',
            'fecha_creacion' => '2026-01-01 10:00:00',
        ],
        [
            'tipo_persona' => 'JURIDICA',
            'numero_documento' => '900123456',
            'nombres' => null,
            'apellidos' => null,
            'razon_social' => 'Ada Enterprise',
            'correo' => 'contacto@example.test',
            'etapa_cliente' => 'ACTIVO',
            'fecha_creacion' => '2026-01-02 10:00:00',
        ],
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->get(route('comercial.clientes.index', [
        'buscar' => 'ada',
        'tipo_persona' => 'NATURAL',
        'etapa_cliente' => 'PROSPECTO',
    ]))
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertDontSee('Ada Enterprise')
        ->assertSee('1 resultado(s)')
        ->assertSee('id="metric-clientes-total">2', false)
        ->assertSee('id="metric-clientes-activos">1', false)
        ->assertSee('id="metric-clientes-prospectos">1', false)
        ->assertSee('ada@example.test')
        ->assertSee(route('comercial.clientes.edit', 1), false)
        ->assertSee(route('comercial.cotizaciones.create', ['id_cliente' => 1]), false);
});

test('shows the customer form, stores new customers, and updates existing customer data and stage', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

    $attachedDatabaseNames = array_column(DB::select('PRAGMA database_list'), 'name');
    if (! in_array('comercial', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS comercial");
    }
    if (! in_array('seguridad', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS seguridad");
    }

    Schema::dropIfExists('comercial.clientes');
    Schema::dropIfExists('seguridad.catalogos_generales');

    Schema::create('seguridad.catalogos_generales', function (Blueprint $table): void {
        $table->increments('id_catalogo');
        $table->string('tipo_catalogo');
        $table->integer('id_padre')->nullable();
        $table->string('codigo')->nullable();
        $table->string('nombre');
        $table->boolean('estado')->default(true);
    });

    DB::table('seguridad.catalogos_generales')->insert([
        [
            'id_catalogo' => 1,
            'tipo_catalogo' => 'TIPO_DOCUMENTO',
            'codigo' => 'CC',
            'nombre' => 'Cédula de ciudadanía',
            'estado' => true,
        ],
        [
            'id_catalogo' => 2,
            'tipo_catalogo' => 'CIUDAD',
            'codigo' => 'MED',
            'nombre' => 'Medellín',
            'estado' => true,
        ],
    ]);

    Schema::create('comercial.clientes', function (Blueprint $table): void {
        $table->increments('id_cliente');
        $table->string('tipo_persona');
        $table->integer('id_tipo_documento');
        $table->string('numero_documento');
        $table->string('digito_verificacion', 1)->nullable();
        $table->string('nombres', 150)->nullable();
        $table->string('apellidos', 150)->nullable();
        $table->string('razon_social', 200)->nullable();
        $table->string('correo', 150);
        $table->string('telefono', 20)->nullable();
        $table->string('direccion', 200)->nullable();
        $table->integer('id_ubicacion')->nullable();
        $table->integer('id_responsable')->nullable();
        $table->boolean('acepta_habeas_data')->default(false);
        $table->timestamp('fecha_aceptacion_habeas_data')->nullable();
        $table->string('etapa_cliente');
        $table->timestamp('fecha_creacion')->nullable();
        $table->timestamp('fecha_actualizacion')->nullable();
    });

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->get(route('comercial.clientes.create'))
        ->assertOk()
        ->assertSee('Registrar nuevo cliente')
        ->assertSee('Cédula de ciudadanía');

    $datosCliente = [
        'tipo_persona' => 'NATURAL',
        'id_tipo_documento' => 1,
        'numero_documento' => '123456789',
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
        'correo' => 'ADA@EXAMPLE.TEST',
        'telefono' => '3001234567',
        'direccion' => 'Calle 1',
        'id_ubicacion' => 2,
        'acepta_habeas_data' => '1',
    ];

    $this->post(route('comercial.clientes.store'), $datosCliente)
        ->assertRedirect(route('comercial.clientes.index'))
        ->assertSessionHas('status', 'Cliente registrado correctamente.');

    $this->assertDatabaseHas('comercial.clientes', [
        'tipo_persona' => 'NATURAL',
        'id_tipo_documento' => 1,
        'numero_documento' => '123456789',
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
        'correo' => 'ada@example.test',
        'id_ubicacion' => 2,
        'acepta_habeas_data' => 1,
        'etapa_cliente' => 'PROSPECTO',
    ]);

    expect(DB::table('comercial.clientes')->value('fecha_aceptacion_habeas_data'))->not->toBeNull();

    $datosEmpresa = [
        'tipo_persona' => 'JURIDICA',
        'id_tipo_documento' => 1,
        'numero_documento' => '900123456',
        'correo' => 'contacto@example.test',
    ];

    $this->from(route('comercial.clientes.create'))
        ->post(route('comercial.clientes.store'), $datosEmpresa)
        ->assertRedirect(route('comercial.clientes.create'))
        ->assertSessionHasErrors('razon_social');

    $datosEmpresa['razon_social'] = 'Ada Enterprise';

    $this->post(route('comercial.clientes.store'), $datosEmpresa)
        ->assertRedirect(route('comercial.clientes.index'))
        ->assertSessionHas('status', 'Cliente registrado correctamente.');

    $this->assertDatabaseHas('comercial.clientes', [
        'tipo_persona' => 'JURIDICA',
        'numero_documento' => '900123456',
        'razon_social' => 'Ada Enterprise',
        'nombres' => null,
        'apellidos' => null,
    ]);

    $clienteId = DB::table('comercial.clientes')
        ->where('numero_documento', '123456789')
        ->value('id_cliente');
    $fechaAceptacionOriginal = DB::table('comercial.clientes')
        ->where('id_cliente', $clienteId)
        ->value('fecha_aceptacion_habeas_data');

    $this->get(route('comercial.clientes.edit', $clienteId))
        ->assertOk()
        ->assertSee('Editar cliente')
        ->assertSee('name="etapa_cliente"', false)
        ->assertSee('value="Ada"', false);

    $datosActualizacion = [
        'tipo_persona' => 'NATURAL',
        'id_tipo_documento' => 1,
        'numero_documento' => '123456789',
        'nombres' => 'Ada',
        'apellidos' => 'Lovelace',
        'correo' => 'ada@example.test',
        'telefono' => '3009876543',
        'direccion' => 'Carrera 2',
        'id_ubicacion' => 2,
        'acepta_habeas_data' => '1',
        'etapa_cliente' => 'ACTIVO',
    ];

    $this->put(route('comercial.clientes.update', $clienteId), $datosActualizacion)
        ->assertRedirect(route('comercial.clientes.index'))
        ->assertSessionHas('status', 'Cliente actualizado correctamente.');

    $this->assertDatabaseHas('comercial.clientes', [
        'id_cliente' => $clienteId,
        'numero_documento' => '123456789',
        'correo' => 'ada@example.test',
        'telefono' => '3009876543',
        'direccion' => 'Carrera 2',
        'etapa_cliente' => 'ACTIVO',
        'acepta_habeas_data' => 1,
    ]);

    expect(DB::table('comercial.clientes')
        ->where('id_cliente', $clienteId)
        ->value('fecha_aceptacion_habeas_data'))->toBe($fechaAceptacionOriginal);

    $this->from(route('comercial.clientes.edit', $clienteId))
        ->put(route('comercial.clientes.update', $clienteId), [
            ...$datosActualizacion,
            'correo' => 'contacto@example.test',
            'etapa_cliente' => 'ETAPA_INVALIDA',
        ])
        ->assertRedirect(route('comercial.clientes.edit', $clienteId))
        ->assertSessionHasErrors(['correo', 'etapa_cliente']);

    $this->assertDatabaseHas('comercial.clientes', [
        'id_cliente' => $clienteId,
        'correo' => 'ada@example.test',
        'etapa_cliente' => 'ACTIVO',
    ]);

    $this->from(route('comercial.clientes.create'))
        ->post(route('comercial.clientes.store'), $datosCliente)
        ->assertRedirect(route('comercial.clientes.create'))
        ->assertSessionHasErrors(['numero_documento', 'correo']);

    $this->assertDatabaseCount('comercial.clientes', 2);
});
