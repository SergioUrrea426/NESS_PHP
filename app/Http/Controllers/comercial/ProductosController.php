<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\NaturalezaProducto;
use App\Exports\Comercial\ProductosExport;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Productos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
        $catalogos = DB::table('seguridad.catalogos_generales')
            ->whereIn('tipo_catalogo', ['CATEGORIA_PRODUCTO', 'MARCA', 'UNIDAD_MEDIDA'])
            ->where('estado', true)
            ->orderBy('nombre')
            ->get(['id_catalogo', 'tipo_catalogo', 'nombre']);

        return view('comercial.ProductosCrear', [
            'categorias' => $catalogos->where('tipo_catalogo', 'CATEGORIA_PRODUCTO'),
            'marcas' => $catalogos->where('tipo_catalogo', 'MARCA'),
            'unidades' => $catalogos->where('tipo_catalogo', 'UNIDAD_MEDIDA'),
            'naturalezas' => NaturalezaProducto::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $connection = DB::getDefaultConnection();

        $datos = $request->validate([
            'sku' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique($connection.'.comercial.productos', 'sku'),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'id_categoria' => [
                'nullable',
                'integer',
                Rule::exists($connection.'.seguridad.catalogos_generales', 'id_catalogo')
                    ->where('tipo_catalogo', 'CATEGORIA_PRODUCTO')
                    ->where('estado', true),
            ],
            'id_marca' => [
                'nullable',
                'integer',
                Rule::exists($connection.'.seguridad.catalogos_generales', 'id_catalogo')
                    ->where('tipo_catalogo', 'MARCA')
                    ->where('estado', true),
            ],
            'id_unidad_medida' => [
                'required',
                'integer',
                Rule::exists($connection.'.seguridad.catalogos_generales', 'id_catalogo')
                    ->where('tipo_catalogo', 'UNIDAD_MEDIDA')
                    ->where('estado', true),
            ],
            'naturaleza' => ['required', Rule::enum(NaturalezaProducto::class)],
            'precio_base' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ]);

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
