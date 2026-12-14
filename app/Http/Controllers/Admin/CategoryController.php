<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $counts = Category::withCount('products')->get()->keyBy('id');

        // Searching shows a flat result; otherwise show the tree.
        $tree = Category::tree();
        if ($term !== '') {
            $ids = Category::where(fn ($w) => Search::like($w, ['name'], $term))->pluck('id')->all();
            $tree = $tree->filter(fn ($c) => in_array($c->id, $ids, true))->values();
        }
        foreach ($tree as $c) {
            $c->products_count = $counts[$c->id]->products_count ?? 0;
        }

        return view('admin.categories.index', ['categories' => $tree, 'allCategories' => Category::tree()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $category = Category::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
        if ($request->hasFile('image')) {
            $category->update(['image' => $this->storeImage($request, $category)]);
        }

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);

        if (! empty($data['parent_id']) && in_array((int) $data['parent_id'], Category::withDescendants($category->id), true)) {
            return back()->withErrors(['parent_id' => 'A category cannot sit under itself or its own sub-category.'])->withInput();
        }

        if ($request->hasFile('image')) {
            $this->forgetImage($category);
            $data['image'] = $this->storeImage($request, $category);
        } elseif ($request->boolean('remove_image')) {
            $this->forgetImage($category);
            $data['image'] = null;
        }
        $category->update($data);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        // Sub-categories move up one level; products keep existing without a category.
        Category::where('parent_id', $category->id)->update(['parent_id' => $category->parent_id]);
        $this->forgetImage($category);
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    protected function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'.($category ? ','.$category->id : '')],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        unset($data['image']);
        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    protected function storeImage(Request $request, Category $category): string
    {
        $file = $request->file('image');
        $name = Str::random(20).'.'.$file->guessExtension();
        $file->move(public_path('uploads/categories'), $name);

        return 'uploads/categories/'.$name;
    }

    protected function forgetImage(Category $category): void
    {
        if ($category->image && str_starts_with($category->image, 'uploads/categories/')) {
            @unlink(public_path($category->image));
        }
    }
}
