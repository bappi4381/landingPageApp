@extends('layouts.admin')
@section('title', $page->exists ? 'Edit page' : 'New page')
@section('heading', $page->exists ? 'Edit page: /'.$page->slug : 'New landing page')

@section('content')
@php $input = 'w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-brand'; @endphp
<form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" enctype="multipart/form-data" class="max-w-4xl space-y-5">
    @csrf
    @if ($page->exists) @method('PUT') @endif

    <div class="rounded-2xl bg-white border border-slate-200 p-5 grid sm:grid-cols-2 gap-4">
        <h2 class="sm:col-span-2 font-semibold">Page settings</h2>
        <div><label class="text-sm font-medium">URL slug</label>
            <div class="flex items-center rounded-xl border border-gray-200 px-3"><span class="text-sm text-gray-400">/</span><input name="slug" value="{{ old('slug', $page->slug) }}" required class="w-full px-1 py-2.5 text-sm outline-none"></div></div>
        <div><label class="text-sm font-medium">Product</label>
            <select name="product_id" class="{{ $input }}">
                @foreach ($products as $p)<option value="{{ $p->id }}" @selected(old('product_id', $page->product_id) == $p->id)>{{ $p->name }} ({{ $p->type }})</option>@endforeach
            </select></div>
        <div><label class="text-sm font-medium">Internal title</label><input name="title" value="{{ old('title', $page->title) }}" required class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Headline</label><input name="headline" value="{{ old('headline', $page->headline) }}" required class="{{ $input }}"></div>
        <div class="sm:col-span-2"><label class="text-sm font-medium">Sub-headline</label><input name="subheadline" value="{{ old('subheadline', $page->subheadline) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Template</label>
            <select name="template" class="{{ $input }}">@foreach (['default', 'minimal'] as $t)<option value="{{ $t }}" @selected(old('template', $page->template) === $t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
        <div><label class="text-sm font-medium">Status</label>
            <select name="status" class="{{ $input }}">@foreach (['draft', 'published'] as $t)<option value="{{ $t }}" @selected(old('status', $page->status) === $t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
        <div><label class="text-sm font-medium">Facebook Pixel ID <span class="text-gray-400 font-normal">(khali = default)</span></label><input name="pixel_id" value="{{ old('pixel_id', $page->pixel_id) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Offer ends at</label><input type="datetime-local" name="offer_ends_at" value="{{ old('offer_ends_at', $page->offer_ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">SEO title</label><input name="seo_title" value="{{ old('seo_title', $page->seo_title) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">SEO description</label><input name="seo_description" value="{{ old('seo_description', $page->seo_description) }}" class="{{ $input }}"></div>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200 p-5">
        <h2 class="font-semibold mb-1">Payment methods on this page</h2>
        <p class="text-xs text-gray-400 mb-3">Shudhu on kora ar credential deya gateway customer-er checkout-e dekhabe.</p>
        <div class="flex flex-wrap gap-3 text-sm">
            @foreach ($gateways as $g)
                <label class="flex items-center gap-2 rounded-xl border border-gray-200 px-3 py-2">
                    <input type="checkbox" name="gateways[]" value="{{ $g->id }}" @checked(in_array($g->id, old('gateways', $selected)))>
                    {{ $g->label }}
                    @unless ($g->isUsable())<span class="text-xs text-amber-600">(off / no credentials)</span>@endunless
                </label>
            @endforeach
        </div>
    </div>

    @if ($page->exists)
        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <h2 class="font-semibold mb-1">Sections</h2>
            <p class="text-xs text-gray-400 mb-4">On/off kore, sort number diye (choto number age) sajan. Order form sob somoy sobar shese thakbe. Items: ek line-e ekta.</p>
            <div class="space-y-4">
                @foreach ($page->sections as $s)
                    <div class="rounded-xl border border-gray-100 p-4">
                        <div class="flex items-center gap-4 mb-3">
                            <label class="flex items-center gap-2 font-medium text-sm"><input type="checkbox" name="sections[{{ $s->id }}][is_active]" @checked($s->is_active)> {{ \App\Models\LandingPage::SECTION_TYPES[$s->type] ?? $s->type }}</label>
                            <label class="ml-auto text-xs text-gray-500">Sort <input type="number" name="sections[{{ $s->id }}][sort_order]" value="{{ $s->sort_order }}" class="w-16 rounded-lg border border-gray-200 px-2 py-1 ml-1"></label>
                        </div>
                        @php
                            $c = $s->content ?? [];
                            $name = "sections[{$s->id}]";
                            $list = implode("\n", $c['items'] ?? []);
                            $fileInput = 'block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700';
                        @endphp
                        <div class="grid gap-3">
                            @if ($s->type === 'video')
                                <input type="url" name="{{ $name }}[body]" value="{{ $c['body'] ?? '' }}" placeholder="Video link: https://youtu.be/..." class="{{ $input }}">
                                <p class="text-xs text-gray-400">YouTube (Shorts soho), Vimeo, Facebook video ba .mp4 link.</p>
                                <input name="{{ $name }}[title]" value="{{ $c['title'] ?? '' }}" placeholder="Title (optional)" class="{{ $input }}">
                                <input type="hidden" name="{{ $name }}[items]" value="{{ $list }}">
                            @else
                                <input name="{{ $name }}[title]" value="{{ $c['title'] ?? '' }}" placeholder="Title" class="{{ $input }}">
                                @if (in_array($s->type, ['hero', 'offer']))
                                    <input name="{{ $name }}[body]" value="{{ $c['body'] ?? '' }}" placeholder="Text" class="{{ $input }}">
                                    <input type="hidden" name="{{ $name }}[items]" value="{{ $list }}">
                                @else
                                    <input type="hidden" name="{{ $name }}[body]" value="{{ $c['body'] ?? '' }}">
                                @endif
                            @endif

                            @if ($s->type === 'hero')
                                <div>
                                    <p class="mb-1 text-sm font-medium">Banner image</p>
                                    @if (! empty($c['image']))
                                        <div class="mb-2 flex items-center gap-3">
                                            <img src="{{ \App\Models\PageSection::imageUrl($c['image']) }}" alt="" class="h-20 w-20 rounded-lg object-cover">
                                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $name }}[remove_image]" value="1"> Remove</label>
                                        </div>
                                    @endif
                                    <input type="file" name="hero[{{ $s->id }}]" accept="image/jpeg,image/png,image/webp" class="{{ $fileInput }}">
                                    <p class="mt-1 text-xs text-gray-400">JPG, PNG ba WebP, max 4MB. Square (1000×1000) chobi shobcheye bhalo dekhay.</p>
                                </div>
                            @elseif ($s->type === 'gallery')
                                @if (! empty($c['items']))
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($c['items'] as $img)
                                            <label class="text-xs text-gray-500">
                                                <img src="{{ \App\Models\PageSection::imageUrl($img) }}" alt="" class="mb-1 h-20 w-20 rounded-lg object-cover">
                                                <input type="checkbox" name="{{ $name }}[remove][]" value="{{ $img }}"> Remove
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                <input type="file" name="uploads[{{ $s->id }}][]" multiple accept="image/jpeg,image/png,image/webp" class="{{ $fileInput }}">
                                <p class="text-xs text-gray-400">Ekshathe onek chobi select kora jay. Protita max 4MB.</p>
                                <textarea name="{{ $name }}[items]" rows="2" placeholder="Image link (optional), ek line-e ekta" class="{{ $input }}">{{ $list }}</textarea>
                            @elseif (in_array($s->type, ['features', 'reviews', 'faq']))
                                <textarea name="{{ $name }}[items]" rows="3" placeholder="{{ $s->type === 'faq' ? 'Proshno | Uttor (ek line-e ekta)' : 'Ek line-e ekta' }}" class="{{ $input }}">{{ $list }}</textarea>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="flex gap-3">
        <button class="rounded-xl bg-brand text-white px-6 py-2.5 text-sm font-medium">Save page</button>
        @if ($page->exists)<a target="_blank" href="{{ route('page.show', $page->slug) }}" class="rounded-xl border border-gray-200 bg-white px-6 py-2.5 text-sm">Preview</a>@endif
        <a href="{{ route('admin.pages.index') }}" class="rounded-xl border border-gray-200 bg-white px-6 py-2.5 text-sm">Back</a>
    </div>
</form>
@endsection
