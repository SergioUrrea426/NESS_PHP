<?php

use App\Http\Middleware\SetPostgresSessionContext;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function prepararTablasNuevaCotizacionControllerTest(): void
{
    $attachedDatabaseNames = array_column(DB::select('PRAGMA database_list'), 'name');
    if (! in_array('comercial', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS comercial");
    }
    if (! in_array('seguridad', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS seguridad");
    }

    Schema::dropIfExists('comercial.detalle_venta');
    Schema::dropIfExists('comercial.ventas');
    Schema::dropIfExists('comercial.oportunidades');
    Schema::dropIfExists('comercial.productos');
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

    Schema::create('comercial.productos', function (Blueprint $table): void {
        $table->increments('id_producto');
        $table->string('nombre');
        $table->decimal('precio_base', 15, 2);
        $table->boolean('estado')->default(true);
    });

    Schema::create('comercial.oportunidades', function (Blueprint $table): void {
        $table->increments('id_oportunidad');
        $table->unsignedInteger('id_cliente');
    });

    Schema::create('comercial.ventas', function (Blueprint $table): void {
        $table->increments('id_venta');
        $table->unsignedInteger('id_cliente');
        $table->unsignedInteger('id_oportunidad')->nullable();
        $table->unsignedInteger('id_vendedor');
        $table->string('estado');
        $table->timestamp('fecha_creacion')->nullable();
        $table->timestamp('fecha_vencimiento')->nullable();
        $table->string('condiciones_pago', 20)->nullable();
        $table->decimal('subtotal', 15, 2);
        $table->decimal('descuento_total', 15, 2);
        $table->decimal('impuesto_total', 15, 2);
        $table->decimal('total', 15, 2);
        $table->string('prefijo')->default('');
        $table->integer('numero_factura')->nullable();
        $table->timestamp('fecha_factura')->nullable();
        $table->string('cufe', 100)->nullable();
        $table->string('observaciones', 255)->nullable();
        $table->timestamp('fecha_actualizacion')->nullable();
    });

    Schema::create('comercial.detalle_venta', function (Blueprint $table): void {
        $table->increments('id_detalle');
        $table->unsignedInteger('id_venta');
        $table->unsignedInteger('id_producto');
        $table->decimal('cantidad', 12, 2);
        $table->decimal('precio_unitario', 15, 2);
        $table->decimal('porcentaje_descuento', 5, 2)->default(0);
        $table->decimal('porcentaje_impuesto', 5, 2)->default(0);
        $table->decimal('total', 15, 2);
    });
}

function insertarDatosCotizacionControllerTest(): void
{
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
    DB::table('comercial.productos')->insert([
        'id_producto' => 1,
        'nombre' => 'Servicio de consultoría',
        'precio_base' => 100,
        'estado' => true,
    ]);
}

test('shows available customers, salespeople, and catalog products', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasNuevaCotizacionControllerTest();
    insertarDatosCotizacionControllerTest();

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->get(route('comercial.cotizaciones.create'))
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertSee('Vendedor Uno')
        ->assertSee('id_producto');
});

test('stores a catalog quotation and calculates its totals on the server', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasNuevaCotizacionControllerTest();
    insertarDatosCotizacionControllerTest();

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->post(route('comercial.cotizaciones.store'), [
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'fecha_emision' => now()->toDateString(),
        'fecha_vencimiento' => now()->addDays(30)->toDateString(),
        'porcentaje_impuesto' => 19,
        'items' => [
            [
                'id_producto' => 1,
                'cantidad' => 2,
                'precio_unitario' => 100,
                'porcentaje_descuento' => 10,
            ],
        ],
    ])
        ->assertRedirect(route('comercial.cotizaciones.index'))
        ->assertSessionHas('status', 'Cotización creada correctamente.');

    $this->assertDatabaseHas('comercial.ventas', [
        'id_cliente' => 1,
        'id_vendedor' => 1,
        'estado' => 'COTIZACION',
        'subtotal' => 200,
        'descuento_total' => 20,
        'impuesto_total' => 34.2,
        'total' => 214.2,
    ]);
    $this->assertDatabaseHas('comercial.detalle_venta', [
        'id_venta' => 1,
        'id_producto' => 1,
        'cantidad' => 2,
        'total' => 214.2,
    ]);

    $this->get(route('comercial.cotizaciones.index'))
        ->assertOk()
        ->assertSee('COT-000001')
        ->assertSee('$ 214');
});

test('rejects a quotation without catalog items', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasNuevaCotizacionControllerTest();
    insertarDatosCotizacionControllerTest();

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->from(route('comercial.cotizaciones.create'))
        ->post(route('comercial.cotizaciones.store'), [
            'id_cliente' => 1,
            'id_vendedor' => 1,
            'fecha_emision' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(30)->toDateString(),
            'porcentaje_impuesto' => 19,
        ])
        ->assertRedirect(route('comercial.cotizaciones.create'))
        ->assertSessionHasErrors('items');

    $this->assertDatabaseCount('comercial.ventas', 0);
    $this->assertDatabaseCount('comercial.detalle_venta', 0);
});
