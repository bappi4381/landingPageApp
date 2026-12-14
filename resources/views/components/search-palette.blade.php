{{-- Quick search. Results are built with textContent, so customer-typed text is never run as HTML. --}}
<dialog id="palette" aria-label="Quick search" class="mt-[10vh] w-[94vw] max-w-xl rounded-2xl p-0 shadow-2xl backdrop:bg-pine/50">
    <div class="flex items-center gap-2 border-b border-slate-200 px-4">
        <x-icon name="search" class="h-5 w-5 text-slate-400" />
        <input id="paletteInput" type="search" autocomplete="off" placeholder="Order no, name, phone, TrxID, tracking, product…" class="h-14 w-full border-0 bg-transparent text-sm outline-none" aria-controls="paletteList">
        <button type="button" class="rounded border border-slate-200 px-2 text-xs text-slate-500" onclick="this.closest('dialog').close()">Esc</button>
    </div>
    <div id="paletteList" class="max-h-[60vh] overflow-y-auto p-2" aria-live="polite"></div>
    <div class="flex items-center gap-4 border-t border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-500"><span><kbd class="rounded border border-slate-200 bg-white px-1.5">↑</kbd> <kbd class="rounded border border-slate-200 bg-white px-1.5">↓</kbd> move</span><span><kbd class="rounded border border-slate-200 bg-white px-1.5">Enter</kbd> open</span><span class="ml-auto">Orders, customers, products, pages</span></div>
</dialog>
<script>
(() => {
    const box = document.getElementById('palette'), input = document.getElementById('paletteInput'), list = document.getElementById('paletteList');
    let timer, request, active = -1;
    const el = (tag, cls, text) => Object.assign(document.createElement(tag), { className: cls, textContent: text || '' });
    const hint = text => { list.replaceChildren(el('p', 'px-3 py-8 text-center text-sm text-slate-500', text)); active = -1; };
    const open = () => { if (box.open) return; box.showModal(); input.value = ''; hint('Type at least 2 characters'); input.focus(); };
    const mark = i => {
        const links = [...list.querySelectorAll('a')];
        if (!links.length) return;
        active = (i + links.length) % links.length;
        links.forEach((a, n) => a.classList.toggle('bg-brand-50', n === active));
        links[active].scrollIntoView({ block: 'nearest' });
    };
    const run = async () => {
        const q = input.value.trim();
        request?.abort();
        if (q.length < 2) return hint('Type at least 2 characters');
        request = new AbortController();
        try {
            const res = await fetch(@json(route('admin.search')) + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!res.ok) return hint('Search is not available. Reload the page and try again.');
            const { groups } = await res.json();
            if (!groups.length) return hint('Nothing found for "' + q + '"');
            list.replaceChildren(...groups.flatMap(g => [
                el('p', 'px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400', g.label),
                ...g.items.map(item => {
                    const a = el('a', 'block rounded-lg px-3 py-2 hover:bg-brand-50');
                    a.href = item.url;
                    a.append(el('span', 'block text-sm font-semibold', item.title), el('span', 'block text-xs text-slate-500', item.meta));
                    return a;
                }),
            ]));
            mark(0);
        } catch (e) { if (e.name !== 'AbortError') hint('Search failed. Check your connection.'); }
    };
    document.getElementById('searchBtn').addEventListener('click', open);
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 200); });
    input.addEventListener('keydown', e => {
        if (e.key === 'ArrowDown') { e.preventDefault(); mark(active + 1); }
        if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
        if (e.key === 'Enter') { e.preventDefault(); list.querySelectorAll('a')[active]?.click(); }
    });
    document.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); open(); } });
    box.addEventListener('click', e => { if (e.target === box) box.close(); });
})();
</script>
