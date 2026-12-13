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
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')
                ->when(trim((string) $request->query('q')), fn ($q, $term) => $q->where(fn ($w) => Search::like($w, ['name'], $term)))
                ->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:categories,name']]);
        Category::create(['name' => $data['name'], 'slug' => Str::slug($data['name']) ?: Str::random(6)]);

        return back()->with('success', 'Category added.');
    }

    public function destroy(Category $category)
    {
        $category->delete(); // products keep existing, category becomes empty

        return back()->with('success', 'Category deleted.');
    }
}
