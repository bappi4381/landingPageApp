<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\PageSection;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LandingPageController extends Controller
{
    /** Words that would clash with fixed routes. */
    protected array $reserved = ['admin', 'thank-you', 'download', 'login', 'storage', 'up', 'uploads', 'css', 'shop', 'category'];

    public const SORTS = ['newest' => 'Newest', 'orders' => 'Most orders', 'slug' => 'URL A-Z'];

    public function index(Request $request)
    {
        $term = ltrim(trim((string) $request->query('q')), '/');

        $pages = LandingPage::with(['product.category', 'gateways'])->withCount('orders')
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                Search::like($w, ['slug', 'title', 'headline'], $term);
                $w->orWhereHas('product', fn ($p) => $p->where(fn ($x) => Search::like($x, ['name'], $term)));
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type'), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('type', $request->type)))
            ->when($request->filled('method'), fn ($q) => $q->whereHas('gateways', fn ($g) => $g->where('type', $request->method)));

        match ($request->query('sort')) {
            'orders' => $pages->orderByDesc('orders_count'),
            'slug' => $pages->orderBy('slug'),
            default => $pages->latest(),
        };

        return view('admin.pages.index', [
            'pages' => $pages->paginate(15)->withQueryString(),
            'methods' => PaymentGateway::orderBy('id')->pluck('label', 'type'),
        ]);
    }

    public function create()
    {
        return view('admin.pages.form', [
            'page' => new LandingPage(['status' => 'draft', 'template' => 'default']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'gateways' => PaymentGateway::orderBy('id')->get(),
            'selected' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $page = LandingPage::create($data);
        $page->seedSections();
        $page->gateways()->sync($request->input('gateways', []));

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page created. Now arrange its sections.');
    }

    public function edit(LandingPage $page)
    {
        return view('admin.pages.form', [
            'page' => $page->load('sections'),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'gateways' => PaymentGateway::orderBy('id')->get(),
            'selected' => $page->gateways()->pluck('payment_gateways.id')->all(),
        ]);
    }

    public function update(Request $request, LandingPage $page)
    {
        $data = $this->validated($request, $page);
        $this->validateMedia($request, $page);

        $page->update($data);
        $page->gateways()->sync($request->input('gateways', []));

        foreach ($request->input('sections', []) as $id => $row) {
            $section = $page->sections()->find($id);
            if (! $section) {
                continue;
            }

            $items = collect(preg_split('/\R/', $row['items'] ?? ''))->map(fn ($l) => trim($l))->filter();
            $image = $section->content['image'] ?? null;

            if ($section->type === 'gallery') {
                $items = $items->reject(fn ($l) => in_array($l, $row['remove'] ?? [], true));
                foreach ($request->file("uploads.$id", []) as $file) {
                    $items->push($this->storeImage($file, $page));
                }
            }

            if ($section->type === 'hero') {
                if (! empty($row['remove_image'])) {
                    $image = null;
                }
                if ($file = $request->file("hero.$id")) {
                    $image = $this->storeImage($file, $page);
                }
            }

            $section->update([
                'is_active' => isset($row['is_active']),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'content' => array_filter([
                    'title' => $row['title'] ?? '',
                    'body' => $row['body'] ?? '',
                    'items' => $items->values()->all(),
                    'image' => $image,
                ], fn ($v) => $v !== null),
            ]);
        }

        return back()->with('success', 'Page saved.');
    }

    /** Check uploads and video links before anything is written. */
    protected function validateMedia(Request $request, LandingPage $page): void
    {
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        $request->validate(['hero.*' => $image, 'uploads.*.*' => $image], [], ['hero.*' => 'banner image', 'uploads.*.*' => 'gallery image']);

        foreach ($page->sections()->where('type', 'video')->get() as $section) {
            $link = trim((string) $request->input("sections.{$section->id}.body"));
            if ($link !== '' && ! PageSection::video($link)) {
                throw ValidationException::withMessages(['video' => 'Video link ta chinte parini. YouTube, Vimeo, Facebook ba .mp4 link din.']);
            }
        }
    }

    /** Saved inside public/, so no "storage:link" step is needed. The file name is random. */
    protected function storeImage(UploadedFile $file, LandingPage $page): string
    {
        $folder = 'uploads/pages/'.$page->id;
        $name = $file->hashName();
        $file->move(public_path($folder), $name);

        return $folder.'/'.$name;
    }

    public function duplicate(LandingPage $page)
    {
        $copy = $page->replicate();
        $copy->slug = $this->freeSlug($page->slug.'-copy');
        $copy->title = $page->title.' (copy)';
        $copy->status = 'draft';
        $copy->save();

        foreach ($page->sections as $section) {
            $copy->sections()->create($section->only(['type', 'content', 'is_active', 'sort_order']));
        }
        $copy->gateways()->sync($page->gateways()->pluck('payment_gateways.id')->all());

        return redirect()->route('admin.pages.edit', $copy)->with('success', 'Page duplicated as draft.');
    }

    public function toggle(LandingPage $page)
    {
        $page->update(['status' => $page->status === 'published' ? 'draft' : 'published']);

        return back()->with('success', $page->status === 'published' ? 'Page is live.' : 'Page unpublished.');
    }

    public function destroy(LandingPage $page)
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    protected function validated(Request $request, ?LandingPage $page = null): array
    {
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('landing_pages', 'slug')->ignore($page?->id), Rule::notIn($this->reserved)],
            'title' => ['required', 'string', 'max:150'],
            'headline' => ['required', 'string', 'max:200'],
            'subheadline' => ['nullable', 'string', 'max:255'],
            'product_id' => ['required', 'exists:products,id'],
            'template' => ['required', Rule::in(['default', 'minimal'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'pixel_id' => ['nullable', 'string', 'max:40'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'offer_ends_at' => ['nullable', 'date'],
        ]);
        $data['slug'] = Str::lower($data['slug']);

        return $data;
    }

    protected function freeSlug(string $base): string
    {
        $slug = $base;
        $i = 2;
        while (LandingPage::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
