<?php

use App\Exports\Comercial\ProductosExport;
use App\Http\Middleware\SetPostgresSessionContext;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

test('requires authentication to edit products', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

    $this->get(route('comercial.productos.edit', 1))
        ->assertRedirect(route('login'));

    $this->put(route('comercial.productos.update', 1))
        ->assertRedirect(route('login'));
});

function prepararTablasProductosControllerTest(): void
{
    $attachedDatabaseNames = array_column(DB::select('PRAGMA database_list'), 'name');
    if (! in_array('comercial', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS comercial");
    }
    if (! in_array('seguridad', $attachedDatabaseNames, true)) {
        DB::statement("ATTACH DATABASE ':memory:' AS seguridad");
    }

    Schema::dropIfExists('comercial.productos');
    Schema::dropIfExists('comercial.clientes');
    Schema::dropIfExists('seguridad.usuarios');
    Schema::dropIfExists('seguridad.catalogos_generales');

    Schema::create('seguridad.catalogos_generales', function (Blueprint $table): void {
        $table->increments('id_catalogo');
        $table->string('tipo_catalogo');
        $table->unsignedInteger('id_padre')->nullable();
        $table->string('codigo');
        $table->string('nombre');
        $table->boolean('estado')->default(true);
    });

    Schema::create('seguridad.usuarios', function (Blueprint $table): void {
        $table->increments('id_usuario');
        $table->string('nombres');
        $table->string('estado');
    });

    Schema::create('comercial.clientes', function (Blueprint $table): void {
        $table->increments('id_cliente');
        $table->string('nombres')->nullable();
        $table->string('apellidos')->nullable();
        $table->string('razon_social')->nullable();
    });

    Schema::create('comercial.productos', function (Blueprint $table): void {
        $table->increments('id_producto');
        $table->string('sku', 30)->nullable()->unique();
        $table->string('nombre', 150);
        $table->string('descripcion', 255)->nullable();
        $table->unsignedInteger('id_categoria')->nullable();
        $table->unsignedInteger('id_marca')->nullable();
        $table->unsignedInteger('id_unidad_medida');
        $table->string('naturaleza')->nullable();
        $table->decimal('precio_base', 15, 2);
        $table->boolean('estado')->default(true);
        $table->timestamp('fecha_creacion')->nullable();
        $table->timestamp('fecha_actualizacion')->nullable();
    });
}

function insertarCatalogosProductosControllerTest(): void
{
    DB::table('seguridad.catalogos_generales')->insert([
        ['id_catalogo' => 1, 'tipo_catalogo' => 'CATEGORIA_PRODUCTO', 'codigo' => 'SERVICIOS', 'nombre' => 'Servicios', 'estado' => true],
        ['id_catalogo' => 2, 'tipo_catalogo' => 'MARCA', 'codigo' => 'NESS', 'nombre' => 'NESS', 'estado' => true],
        ['id_catalogo' => 3, 'tipo_catalogo' => 'UNIDAD_MEDIDA', 'codigo' => 'SERV', 'nombre' => 'Servicio', 'estado' => true],
    ]);
}

test('creates an active product that appears in the catalog and quotation form', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasProductosControllerTest();
    insertarCatalogosProductosControllerTest();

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

    $this->get(route('comercial.productos.create'))
        ->assertOk()
        ->assertSee('Productos')
        ->assertSee('Servicios')
        ->assertSee('Servicio');

    $this->post(route('comercial.productos.store'), [
        'sku' => 'SERV-001',
        'nombre' => 'Consultoría técnica',
        'descripcion' => 'Acompañamiento especializado',
        'id_categoria' => 1,
        'id_marca' => 2,
        'id_unidad_medida' => 3,
        'naturaleza' => 'SERVICIO',
        'precio_base' => 125000,
    ])
        ->assertRedirect(route('comercial.productos.index'))
        ->assertSessionHas('status', 'Producto creado correctamente.');

    $this->assertDatabaseHas('comercial.productos', [
        'sku' => 'SERV-001',
        'nombre' => 'Consultoría técnica',
        'id_unidad_medida' => 3,
        'naturaleza' => 'SERVICIO',
        'precio_base' => 125000,
        'estado' => true,
    ]);

    $this->get(route('comercial.productos.index'))
        ->assertOk()
        ->assertSee('Consultoría técnica')
        ->assertSee('Servicios')
        ->assertSee(route('comercial.productos.edit', 1), false);

    $this->get(route('comercial.cotizaciones.create'))
        ->assertOk()
        ->assertSee('Consultor\\u00eda t\\u00e9cnica')
        ->assertSee('125000');
});

test('updates product details and rejects an SKU used by another product', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasProductosControllerTest();
    insertarCatalogosProductosControllerTest();

    DB::table('comercial.productos')->insert([
        [
            'id_producto' => 1,
            'sku' => 'SERV-001',
            'nombre' => 'Consultoría técnica',
            'descripcion' => 'Acompañamiento especializado',
            'id_categoria' => 1,
            'id_marca' => 2,
            'id_unidad_medida' => 3,
            'naturaleza' => 'SERVICIO',
            'precio_base' => 125000,
            'estado' => true,
        ],
        [
            'id_producto' => 2,
            'sku' => 'SERV-002',
            'nombre' => 'Instalación',
            'descripcion' => null,
            'id_categoria' => null,
            'id_marca' => null,
            'id_unidad_medida' => 3,
            'naturaleza' => 'SERVICIO',
            'precio_base' => 50000,
            'estado' => true,
        ],
    ]);
    DB::table('seguridad.catalogos_generales')
        ->whereIn('id_catalogo', [1, 2, 3])
        ->update(['estado' => false]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->get(route('comercial.productos.edit', 1))
        ->assertOk()
        ->assertSee('Editar producto o servicio')
        ->assertSee('value="SERV-001"', false)
        ->assertSee('name="estado"', false);

    $datosActualizacion = [
        'sku' => 'SERV-001',
        'nombre' => 'Consultoría avanzada',
        'descripcion' => 'Acompañamiento actualizado',
        'id_categoria' => 1,
        'id_marca' => 2,
        'id_unidad_medida' => 3,
        'naturaleza' => 'SERVICIO',
        'precio_base' => 150000,
        'estado' => '0',
    ];

    $this->put(route('comercial.productos.update', 1), $datosActualizacion)
        ->assertRedirect(route('comercial.productos.index'))
        ->assertSessionHas('status', 'Producto actualizado correctamente.');

    $this->assertDatabaseHas('comercial.productos', [
        'id_producto' => 1,
        'sku' => 'SERV-001',
        'nombre' => 'Consultoría avanzada',
        'precio_base' => 150000,
        'estado' => false,
    ]);

    $this->from(route('comercial.productos.edit', 1))
        ->put(route('comercial.productos.update', 1), [
            ...$datosActualizacion,
            'sku' => 'SERV-002',
        ])
        ->assertRedirect(route('comercial.productos.edit', 1))
        ->assertSessionHasErrors('sku');

    $this->assertDatabaseHas('comercial.productos', [
        'id_producto' => 1,
        'sku' => 'SERV-001',
        'nombre' => 'Consultoría avanzada',
        'estado' => false,
    ]);
});

test('rejects a product with a duplicate sku', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasProductosControllerTest();
    insertarCatalogosProductosControllerTest();
    DB::table('comercial.productos')->insert([
        'sku' => 'SERV-001',
        'nombre' => 'Producto existente',
        'id_unidad_medida' => 3,
        'naturaleza' => 'SERVICIO',
        'precio_base' => 100,
        'estado' => true,
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);

    $this->from(route('comercial.productos.create'))
        ->post(route('comercial.productos.store'), [
            'sku' => 'SERV-001',
            'nombre' => 'Otro producto',
            'id_unidad_medida' => 3,
            'naturaleza' => 'SERVICIO',
            'precio_base' => 100,
        ])
        ->assertRedirect(route('comercial.productos.create'))
        ->assertSessionHasErrors('sku');

    $this->assertDatabaseCount('comercial.productos', 1);
});

test('exports matching products and protects spreadsheet formulas', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    prepararTablasProductosControllerTest();
    insertarCatalogosProductosControllerTest();
    DB::table('comercial.productos')->insert([
        [
            'id_producto' => 1,
            'sku' => 'FORMULA-01',
            'nombre' => '=HYPERLINK("https://example.test","Abrir")',
            'id_unidad_medida' => 3,
            'naturaleza' => 'SERVICIO',
            'precio_base' => 100,
            'estado' => true,
        ],
        [
            'id_producto' => 2,
            'sku' => 'NORMAL-01',
            'nombre' => 'Servicio normal',
            'id_unidad_medida' => 3,
            'naturaleza' => 'SERVICIO',
            'precio_base' => 200,
            'estado' => true,
        ],
    ]);

    $this->withoutMiddleware([
        Authenticate::class,
        EnsureEmailIsVerified::class,
        SetPostgresSessionContext::class,
    ]);
    Excel::fake();

    $nombreArchivo = 'productos_'.now()->format('Ymd_His').'.xlsx';

    $this->get(route('comercial.productos.exportar', ['buscar' => 'hyperlink']))
        ->assertOk();

    Excel::assertDownloaded($nombreArchivo, function (ProductosExport $export): bool {
        $productos = $export->query()->get();

        expect($productos)->toHaveCount(1)
            ->and($export->map($productos->first())[2])
            ->toBe('\'=HYPERLINK("https://example.test","Abrir")');

        return true;
    });

    $this->get(route('comercial.productos.index', ['buscar' => 'hyperlink']))
        ->assertOk()
        ->assertSee(route('comercial.productos.exportar', ['buscar' => 'hyperlink']), false);
});
