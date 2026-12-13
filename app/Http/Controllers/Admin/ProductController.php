<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public const SORTS = ['name' => 'Name A-Z', 'newest' => 'Newest', 'high' => 'Price: high to low', 'low' => 'Price: low to high'];

    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $stock = $request->query('stock');

        $products = Product::with(['category', 'variants'])
            ->withCount(['licenseKeys', 'licenseKeys as free_keys_count' => fn ($q) => $q->whereNull('order_id')])
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                Search::like($w, ['name', 'slug', 'description'], $term);
                $w->orWhereHas('variants', fn ($v) => $v->where(fn ($x) => Search::like($x, ['name', 'sku', 'color', 'size'], $term)));
            }))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->active === 'yes'))
            ->when($stock === 'low', fn ($q) => $q->where('type', 'physical')->whereHas('variants', fn ($v) => $v->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_limit')))
            ->when($stock === 'out', fn ($q) => $q->where('type', 'physical')->whereHas('variants', fn ($v) => $v->where('stock', '<=', 0)));

        match ($request->query('sort')) {
            'newest' => $products->latest(),
            'high' => $products->orderByRaw('coalesce(offer_price, price) desc'),
            'low' => $products->orderByRaw('coalesce(offer_price, price) asc'),
            default => $products->orderBy('name'),
        };

        return view('admin.products.index', [
            'products' => $products->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['type' => 'physical', 'is_active' => true, 'download_limit' => 3, 'download_expiry_days' => 7]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = Product::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
        $this->syncVariants($product, $request);
        $this->addLicenseKeys($product, $request);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product->load('variants'),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request));
        $this->syncVariants($product, $request);
        $this->addLicenseKeys($product, $request);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->landingPages()->exists()) {
            return back()->with('error', 'This product is used by a landing page. Delete or change that page first.');
        }
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'type' => ['required', Rule::in(['digital', 'physical'])],
            'price' => ['required', 'numeric', 'min:0'],
            'offer_price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'access_url' => ['nullable', 'url'],
            'download_limit' => ['nullable', 'integer', 'min:0'],
            'download_expiry_days' => ['nullable', 'integer', 'min:1'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['download_limit'] = $data['download_limit'] ?? 3;
        $data['download_expiry_days'] = $data['download_expiry_days'] ?? 7;

        return $data;
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Create, update and remove variants from the repeating rows in the form. */
    protected function syncVariants(Product $product, Request $request): void
    {
        if ($product->type === 'digital') {
            return;
        }
        $rows = collect($request->input('variants', []))->filter(fn ($r) => filled($r['name'] ?? null));
        $keep = [];
        $stock = app(StockService::class);

        foreach ($rows as $row) {
            $attrs = [
                'name' => $row['name'],
                'size' => $row['size'] ?? null,
                'color' => $row['color'] ?? null,
                'weight' => $row['weight'] ?? null,
                'price' => filled($row['price'] ?? null) ? $row['price'] : null,
                'low_stock_limit' => (int) ($row['low_stock_limit'] ?? 5),
            ];
            $newStock = max(0, (int) ($row['stock'] ?? 0));

            $variant = filled($row['id'] ?? null) ? $product->variants()->find($row['id']) : null;
            if ($variant) {
                $variant->update($attrs);
                $stock->setStock($variant, $newStock, 'Product form');
            } else {
                $variant = $product->variants()->create($attrs + ['stock' => 0]);
                $stock->setStock($variant, $newStock, 'Opening stock');
            }
            $keep[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    protected function addLicenseKeys(Product $product, Request $request): void
    {
        if ($product->type !== 'digital' || ! $request->filled('license_keys')) {
            return;
        }
        $keys = collect(preg_split('/\R/', $request->input('license_keys')))->map(fn ($k) => trim($k))->filter();
        foreach ($keys as $key) {
            $product->licenseKeys()->create(['key' => $key]);
        }
    }
}
