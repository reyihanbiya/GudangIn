<?php

namespace App\Http\Controllers;

use App\Models\Persediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    private function baseProductQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('kategori', ''));

        $query = Persediaan::query()
            ->whereNotNull('harga_jual')
            ->where('harga_jual', '>', 0);

        if ($search !== '') {
            $query->where(
                'nama_barang',
                'like',
                '%' . $search . '%'
            );
        }

        if ($category !== '') {
            $query->where('kategori_barang', $category);
        }

        return $query;
    }

    private function getCategories()
    {
        return Persediaan::query()
            ->whereNotNull('harga_jual')
            ->where('harga_jual', '>', 0)
            ->whereNotNull('kategori_barang')
            ->where('kategori_barang', '<>', '')
            ->distinct()
            ->orderBy('kategori_barang', 'asc')
            ->pluck('kategori_barang');
    }

    private function applySort($query, string $sort)
    {
        switch ($sort) {
            case 'price_asc':
                $query->orderBy('harga_jual', 'asc');
                break;

            case 'price_desc':
                $query->orderBy('harga_jual', 'desc');
                break;

            case 'name':
                $query->orderBy('nama_barang', 'asc');
                break;

            case 'latest':
            default:
                // Tabel persediaan tidak memiliki timestamps.
                // Gunakan primary key sebagai pengurutan konsisten.
                $query->orderBy('id_persediaan', 'desc');
                break;
        }

        return $query;
    }

    private function topSellingProducts()
    {
        $salesByProduct = DB::table('detail_penjualan')
            ->select('id_persediaan')
            ->selectRaw('SUM(jumlah_barang) as sold_quantity')
            ->groupBy('id_persediaan');

        return Persediaan::query()
            ->joinSub($salesByProduct, 'sales_by_product', function ($join): void {
                $join->on('persediaan.id_persediaan', '=', 'sales_by_product.id_persediaan');
            })
            ->whereNotNull('persediaan.harga_jual')
            ->where('persediaan.harga_jual', '>', 0)
            ->where('persediaan.stok', '>', 0)
            ->select('persediaan.*', 'sales_by_product.sold_quantity')
            ->orderByDesc('sales_by_product.sold_quantity')
            ->orderBy('persediaan.nama_barang')
            ->limit(4)
            ->get();
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('kategori', ''));
        $sort = (string) $request->query('sort', 'latest');
        $isExplore = $request->query('mode') === 'jelajahi'
            || $category !== ''
            || $search !== '';

        $products = $isExplore
            ? $this->applySort($this->baseProductQuery($request), $sort)
                ->paginate(12)
                ->withQueryString()
            : collect();

        $categories = $this->getCategories();
        $bestsellerProducts = $isExplore ? collect() : $this->topSellingProducts();
        $totalSoldQuantity = (float) $bestsellerProducts->sum('sold_quantity');
        $donutGradient = '#E5D6CA 0% 100%';

        if ($totalSoldQuantity > 0) {
            $palette = ['#805333', '#B9855B', '#D6AF8D', '#75864A'];
            $offset = 0.0;
            $gradientSegments = [];
            $lastIndex = $bestsellerProducts->count() - 1;

            foreach ($bestsellerProducts as $index => $product) {
                $percentage = (float) $product->sold_quantity / $totalSoldQuantity * 100;
                $end = $index === $lastIndex ? 100 : $offset + $percentage;
                $color = $palette[$index % count($palette)];

                $product->setAttribute('sold_percentage', round($percentage, 1));
                $product->setAttribute('chart_color', $color);
                $gradientSegments[] = sprintf('%s %.2f%% %.2f%%', $color, $offset, $end);
                $offset = $end;
            }

            $donutGradient = implode(', ', $gradientSegments);
        }

        return view('customer.products.index', compact(
            'products',
            'categories',
            'search',
            'category',
            'sort',
            'bestsellerProducts',
            'totalSoldQuantity',
            'donutGradient'
        ));
    }

    public function explore(Request $request): RedirectResponse
    {
        $query = $request->query();
        $query['mode'] = 'jelajahi';

        return redirect()->route('customer.products.index', $query);
    }

    public function account(): View
    {
        return view('customer.account.index', [
            'profile' => session('customer_profile', []),
            'recentOrders' => session('customer_recent_orders', []),
        ]);
    }

    public function show(string $id_persediaan): View
    {
        $product = Persediaan::query()
            ->where('id_persediaan', $id_persediaan)
            ->firstOrFail();

        abort_unless(
            $product->harga_jual !== null
            && (float) $product->harga_jual > 0,
            404
        );

        return view('customer.products.show', compact('product'));
    }
}
