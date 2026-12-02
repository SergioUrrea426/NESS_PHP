<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\NaturalezaProducto;
use App\Exports\Comercial\ProductosExport;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Productos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductosController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $this->validarFiltros($request);
        $productos = $this->consultaFiltrada($filtros)
            ->orderByDesc('producto.id_producto')
            ->paginate(15)
            ->withQueryString();
        $totalProductos = Productos::query()->count();
        $productosActivos = Productos::query()->where('estado', true)->count();

        return view('comercial.Productos', compact(
            'productos',
            'totalProductos',
            'productosActivos',
            'filtros',
        ));
    }

    public function exportar(Request $request): BinaryFileResponse
    {
        $filtros = $this->validarFiltros($request);
        $query = $this->consultaFiltrada($filtros)
            ->orderByDesc('producto.id_producto');

        return Excel::download(
            new ProductosExport($query),
            'productos_'.now()->format('Ymd_His').'.xlsx',
        );
    }

    public function create(): View
    {
        return view('comercial.ProductosCrear', $this->opcionesFormulario() + [
            'producto' => null,
        ]);
    }

    public function edit(Productos $producto): View
    {
        return view('comercial.ProductosCrear', $this->opcionesFormulario($producto) + compact('producto'));
    }

    /**
     * @return array{
     *     categorias: Collection<int, \stdClass>,
     *     marcas: Collection<int, \stdClass>,
     *     unidades: Collection<int, \stdClass>,
     *     naturalezas: list<NaturalezaProducto>
     * }
     */
    private function opcionesFormulario(?Productos $producto = null): array
    {
        $catalogosActuales = $producto === null ? [] : array_filter([
            $producto->id_categoria,
            $producto->id_marca,
            $producto->id_unidad_medida,
        ]);
        $catalogos = DB::table('seguridad.catalogos_generales')
            ->whereIn('tipo_catalogo', ['CATEGORIA_PRODUCTO', 'MARCA', 'UNIDAD_MEDIDA'])
            ->where(function (QueryBuilder $query) use ($catalogosActuales): void {
                $query->where('estado', true);

                if ($catalogosActuales !== []) {
                    $query->orWhereIn('id_catalogo', $catalogosActuales);
                }
            })
            ->orderBy('nombre')
            ->get(['id_catalogo', 'tipo_catalogo', 'nombre']);

        return [
            'categorias' => $catalogos->where('tipo_catalogo', 'CATEGORIA_PRODUCTO'),
            'marcas' => $catalogos->where('tipo_catalogo', 'MARCA'),
            'unidades' => $catalogos->where('tipo_catalogo', 'UNIDAD_MEDIDA'),
            'naturalezas' => NaturalezaProducto::cases(),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validarDatosProducto($request);

        Productos::query()->create([
            'sku' => isset($datos['sku']) ? trim($datos['sku']) : null,
            'nombre' => trim($datos['nombre']),
            'descripcion' => isset($datos['descripcion']) ? trim($datos['descripcion']) : null,
            'id_categoria' => $datos['id_categoria'] ?? null,
            'id_marca' => $datos['id_marca'] ?? null,
            'id_unidad_medida' => $datos['id_unidad_medida'],
            'naturaleza' => NaturalezaProducto::from($datos['naturaleza']),
            'precio_base' => $datos['precio_base'],
            'estado' => true,
        ]);

        return redirect()
            ->route('comercial.productos.index')
            ->with('status', 'Producto creado correctamente.');
    }

    public function update(Request $request, Productos $producto): RedirectResponse
    {
        $datos = $this->validarDatosProducto($request, $producto);

        $producto->update([
            'sku' => isset($datos['sku']) ? trim($datos['sku']) : null,
            'nombre' => trim($datos['nombre']),
            'descripcion' => isset($datos['descripcion']) ? trim($datos['descripcion']) : null,
            'id_categoria' => $datos['id_categoria'] ?? null,
            'id_marca' => $datos['id_marca'] ?? null,
            'id_unidad_medida' => $datos['id_unidad_medida'],
            'naturaleza' => NaturalezaProducto::from($datos['naturaleza']),
            'precio_base' => $datos['precio_base'],
            'estado' => $datos['estado'],
        ]);

        return redirect()
            ->route('comercial.productos.index')
            ->with('status', 'Producto actualizado correctamente.');
    }

    private function validarDatosProducto(Request $request, ?Productos $producto = null): array
    {
        $connection = DB::getDefaultConnection();
        $skuUnico = Rule::unique($connection.'.comercial.productos', 'sku');

        if ($producto !== null) {
            $skuUnico->ignore($producto->id_producto, 'id_producto');
        }

        $reglas = [
            'sku' => [
                'nullable',
                'string',
                'max:30',
                $skuUnico,
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'id_categoria' => [
                'nullable',
                'integer',
                $this->reglaCatalogoActivo('CATEGORIA_PRODUCTO', $producto?->id_categoria),
            ],
            'id_marca' => [
                'nullable',
                'integer',
                $this->reglaCatalogoActivo('MARCA', $producto?->id_marca),
            ],
            'id_unidad_medida' => [
                'required',
                'integer',
                $this->reglaCatalogoActivo('UNIDAD_MEDIDA', $producto?->id_unidad_medida),
            ],
            'naturaleza' => ['required', Rule::enum(NaturalezaProducto::class)],
            'precio_base' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];

        if ($producto !== null) {
            $reglas['estado'] = ['required', 'boolean'];
        }

        return $request->validate($reglas);
    }

    private function reglaCatalogoActivo(string $tipoCatalogo, ?int $catalogoActual): Exists
    {
        $connection = DB::getDefaultConnection();

        return Rule::exists($connection.'.seguridad.catalogos_generales', 'id_catalogo')
            ->where('tipo_catalogo', $tipoCatalogo)
            ->where(function (QueryBuilder $query) use ($catalogoActual): void {
                $query->where('estado', true);

                if ($catalogoActual !== null) {
                    $query->orWhere('id_catalogo', $catalogoActual);
                }
            });
    }

    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
        ]);
    }

    private function consultaFiltrada(array $filtros): Builder
    {
        $query = Productos::query()
            ->from('comercial.productos as producto')
            ->leftJoin(
                'seguridad.catalogos_generales as categorias',
                'categorias.id_catalogo',
                '=',
                'producto.id_categoria',
            )
            ->leftJoin(
                'seguridad.catalogos_generales as marcas',
                'marcas.id_catalogo',
                '=',
                'producto.id_marca',
            )
            ->leftJoin(
                'seguridad.catalogos_generales as unidades',
                'unidades.id_catalogo',
                '=',
                'producto.id_unidad_medida',
            )
            ->select(
                'producto.*',
                'categorias.nombre as categoria_nombre',
                'marcas.nombre as marca_nombre',
                'unidades.nombre as unidad_nombre',
            );

        if (! empty($filtros['buscar'])) {
            $termino = '%'.mb_strtolower(trim($filtros['buscar'])).'%';

            $query->where(function ($productoQuery) use ($termino): void {
                $productoQuery->whereRaw('LOWER(producto.nombre) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(producto.sku) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(producto.descripcion) LIKE ?', [$termino]);
            });
        }

        return $query;
    }
}
