<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LandingPage;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /** /shop and /category/{slug}: published landing pages, grouped by product category. */
    public function index(Request $request, ?Category $category = null)
    {
        abort_if($category && ! $category->is_active, 404);

        $tree = Category::tree(onlyActive: true);
        $ids = $category ? Category::withDescendants($category->id) : null;

        $pages = LandingPage::published()
            ->with('product.variants')
            ->whereHas('product', fn ($q) => $q->where('is_active', true)
                ->when($ids, fn ($q) => $q->whereIn('category_id', $ids)))
            ->when(trim((string) $request->query('q')), fn ($q, $term) => $q->where(fn ($w) => \App\Support\Search::like($w, ['title', 'headline'], $term)))
            ->latest()->paginate(24)->withQueryString();

        return view('front.shop', [
            'category' => $category,
            'top' => $tree->where('parent_id', $category?->id)->values(),
            'siblings' => $tree->where('depth', 0)->values(),
            'pages' => $pages,
        ]);
    }
}
