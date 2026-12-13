<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\DeliveryArea;
use App\Models\LandingPage;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function show(Request $request, LandingPage $page)
    {
        // Admins can preview drafts while logged in.
        abort_unless($page->status === 'published' || $request->user(), 404);

        $page->load(['product.variants', 'product.category', 'sections']);
        $product = $page->product;

        // A gateway shows only when it is ticked for this page, turned on, and has credentials.
        $methods = $page->gateways()->enabled()->get()->filter->isUsable()->values();
        if ($product->isDigital()) {
            $methods = $methods->reject(fn ($g) => $g->type === 'cod')->values();
        }

        return view('front.page', [
            'page' => $page,
            'product' => $product,
            'sections' => $page->sections->where('is_active', true),
            'methods' => $methods,
            'areas' => $product->isDigital() ? collect() : DeliveryArea::orderBy('name')->get(),
            'soldOut' => $product->isOutOfStock(),
            'pixelId' => $page->effectivePixelId(),
        ]);
    }
}
