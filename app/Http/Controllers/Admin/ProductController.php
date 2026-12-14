<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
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
            ->when($request->filled('category'), fn ($q) => $q->whereIn('category_id', Category::withDescendants((int) $request->category)))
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
            'categories' => Category::tree(),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['type' => 'physical', 'is_active' => true, 'download_limit' => 3, 'download_expiry_days' => 7]),
            'categories' => Category::tree(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->checkSkus($request);
        $slug = filled($request->input('slug')) ? $this->uniqueSlug((string) $request->input('slug')) : $this->uniqueSlug($data['name']);
        $product = Product::create(array_diff_key($data, ['image' => 1]) + ['slug' => $slug]);
        $this->saveImages($product, $request);
        $this->syncVariants($product, $request);
        $this->addLicenseKeys($product, $request);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product->load('variants'),
            'categories' => Category::tree(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);
        $this->checkSkus($request, $product);
        $slug = Str::slug((string) $request->input('slug'));
        if ($slug !== '' && $slug !== $product->slug) {
            $data['slug'] = $this->uniqueSlug($slug, $product->id);
        }
        $product->update(array_diff_key($data, ['image' => 1]));
        $this->saveImages($product, $request);
        $this->syncVariants($product, $request);
        $this->addLicenseKeys($product, $request);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->landingPages()->exists()) {
            return back()->with('error', 'This product is used by a landing page. Delete or change that page first.');
        }
        File::deleteDirectory(public_path('uploads/products/'.$product->id));
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    /** Copy a product with its variants (stock starts at 0, SKUs and images are not copied). */
    public function duplicate(Product $product)
    {
        $copy = $product->replicate(['slug', 'image', 'gallery']);
        $copy->name = 'Copy of '.$product->name;
        $copy->slug = $this->uniqueSlug($copy->name);
        $copy->is_active = false;
        $copy->save();
        foreach ($product->variants as $v) {
            $copy->variants()->create($v->only(['name', 'size', 'color', 'weight', 'price', 'low_stock_limit']) + ['stock' => 0]);
        }

        return redirect()->route('admin.products.edit', $copy)->with('success', 'Product copied. It is inactive until you turn it on.');
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'], 'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['activate', 'deactivate', 'category'])],
            'category_id' => ['nullable', 'exists:categories,id'],
        ], ['ids.required' => 'Select at least one product.']);

        $q = Product::whereIn('id', $data['ids']);
        match ($data['action']) {
            'activate' => $q->update(['is_active' => true]),
            'deactivate' => $q->update(['is_active' => false]),
            'category' => $q->update(['category_id' => $data['category_id'] ?? null]),
        };

        return back()->with('success', count($data['ids']).' product(s) updated.');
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'slug' => ['nullable', 'string', 'max:150'],
            'download_limit' => ['nullable', 'integer', 'min:0'],
            'download_expiry_days' => ['nullable', 'integer', 'min:1'],
        ]);
        unset($data['gallery'], $data['slug']);
        $data['is_active'] = $request->boolean('is_active');
        $data['download_limit'] = $data['download_limit'] ?? 3;
        $data['download_expiry_days'] = $data['download_expiry_days'] ?? 7;

        return $data;
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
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
                'sku' => filled($row['sku'] ?? null) ? trim($row['sku']) : null,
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

    /** A SKU may appear once in the form and must not belong to another product's variant. */
    protected function checkSkus(Request $request, ?Product $product = null): void
    {
        $seen = [];
        foreach ($request->input('variants', []) as $row) {
            $sku = trim((string) ($row['sku'] ?? ''));
            if ($sku === '' || blank($row['name'] ?? null)) {
                continue;
            }
            $key = mb_strtolower($sku);
            $taken = ProductVariant::where('sku', $sku)->when(filled($row['id'] ?? null), fn ($q) => $q->where('id', '!=', $row['id']))->exists();
            if (isset($seen[$key]) || $taken) {
                throw ValidationException::withMessages(['variants' => "SKU \"{$sku}\" is already used. Each variant needs its own SKU."]);
            }
            $seen[$key] = true;
        }
    }

    /** Main image + gallery: upload new files, drop the ones ticked "remove". */
    protected function saveImages(Product $product, Request $request): void
    {
        $folder = 'uploads/products/'.$product->id;
        $own = fn (?string $path) => $path && str_starts_with($path, $folder.'/');

        $image = $product->image;
        if ($request->hasFile('image')) {
            if ($own($image)) {
                @unlink(public_path($image));
            }
            $image = $this->move($request->file('image'), $folder);
        } elseif ($request->boolean('remove_image')) {
            if ($own($image)) {
                @unlink(public_path($image));
            }
            $image = null;
        }

        $gallery = collect($product->gallery ?? []);
        foreach ((array) $request->input('remove_gallery', []) as $path) {
            if ($own($path) && $gallery->contains($path)) {
                @unlink(public_path($path));
                $gallery = $gallery->reject(fn ($p) => $p === $path);
            }
        }
        foreach ($request->file('gallery', []) as $file) {
            if ($gallery->count() >= 8) {
                break;
            }
            $gallery->push($this->move($file, $folder));
        }

        $product->update(['image' => $image, 'gallery' => $gallery->values()->all()]);
    }

    protected function move($file, string $folder): string
    {
        $name = Str::random(20).'.'.$file->guessExtension();
        $file->move(public_path($folder), $name);

        return $folder.'/'.$name;
    }
}
