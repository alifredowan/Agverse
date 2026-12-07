@extends('cms.layout')
@section('title', 'Content')
@section('header')
<form method="post" action="/admin/logout">@csrf<button type="submit">Sign out</button></form>
@endsection
@section('content')
<style>
    .dash-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .dash-kicker {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--ag-muted);
        margin-bottom: 0.2rem;
    }
    .dash-head h1 {
        margin: 0;
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: -0.02em;
    }
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.35rem;
    }
    .stat-card {
        border-radius: 0.65rem;
        padding: 1.15rem 1.25rem;
        color: #FFFFFF;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 6.25rem;
        box-shadow: var(--ag-shadow);
    }
    .stat-card.forest { background: linear-gradient(135deg, #0B3D2E 0%, #135340 100%); }
    .stat-card.emerald { background: linear-gradient(135deg, #157347 0%, #249D65 100%); }
    .stat-card.harvest { background: linear-gradient(135deg, #B7791F 0%, #D69E2E 100%); }
    .stat-card .stat-label {
        font-size: 0.82rem;
        font-weight: 600;
        opacity: 0.9;
    }
    .stat-card .stat-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
        font-variant-numeric: tabular-nums;
    }
    @media (max-width: 720px) {
        .stat-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="dash-head">
    <div>
        <div class="dash-kicker">Dashboard</div>
        <h1>Website content</h1>
    </div>
    <div class="actions" style="margin:0">
        <button id="new-page">+ New page</button>
        <button id="new-article" class="primary">+ New article</button>
    </div>
</div>

<div class="stat-grid" aria-label="Content summary">
    <div class="stat-card forest">
        <span class="stat-label">Total Entries</span>
        <span class="stat-value" id="stat-total">0</span>
    </div>
    <div class="stat-card emerald">
        <span class="stat-label">Pages</span>
        <span class="stat-value" id="stat-pages">0</span>
    </div>
    <div class="stat-card harvest">
        <span class="stat-label">Articles</span>
        <span class="stat-value" id="stat-articles">0</span>
    </div>
</div>

<div class="columns">
    <aside class="panel">
        <h2 style="font-size:1rem;margin-bottom:0.75rem">Entries</h2>
        <div id="entries" class="entry-list"></div>
    </aside>
    <section class="panel" aria-label="Content editor">
        <h2 id="editor-title" style="font-size:1.1rem">Edit content</h2>
        <div class="actions" id="publish-actions">
            <button data-action="save">Save draft</button>
            <button id="preview">Preview draft</button>
            <button class="primary" data-action="publish">Publish</button>
            <button data-action="unpublish">Unpublish</button>
        </div>
        <p id="status" role="status" aria-live="polite" class="muted"></p>
        <div id="fields"></div>
    </section>
</div>
@endsection
@section('scripts')
<script>
    window.cmsEntries = {{ Illuminate\Support\Js::from($entries) }};
    window.cmsFiles = {{ Illuminate\Support\Js::from($files) }};
    window.cmsTemplates = {{ Illuminate\Support\Js::from($templates) }};
    window.cmsSettingsTemplate = {{ Illuminate\Support\Js::from($settingsTemplate) }};

    (function () {
        var entries = Array.isArray(window.cmsEntries) ? window.cmsEntries : [];
        var pages = entries.filter(function (e) { return e && e.type === 'page'; }).length;
        var articles = entries.filter(function (e) { return e && e.type === 'article'; }).length;
        var elTotal = document.getElementById('stat-total');
        var elPages = document.getElementById('stat-pages');
        var elArticles = document.getElementById('stat-articles');
        if (elTotal) elTotal.textContent = String(entries.length);
        if (elPages) elPages.textContent = String(pages);
        if (elArticles) elArticles.textContent = String(articles);

        var activeFilter = 'all';
        var searchQuery = '';

        function applyEntryFilter() {
            var list = document.getElementById('entries');
            if (!list) return;
            var buttons = list.querySelectorAll('button');
            buttons.forEach(function (btn) {
                var text = (btn.textContent || '').toLowerCase();
                var matchesSearch = !searchQuery || text.indexOf(searchQuery) !== -1;
                var matchesType = activeFilter === 'all' || text.indexOf(activeFilter) !== -1;
                btn.style.display = (matchesSearch && matchesType) ? '' : 'none';
            });
        }

        var searchInput = document.getElementById('admin-search');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                searchQuery = searchInput.value.trim().toLowerCase();
                applyEntryFilter();
            });
        }

        document.querySelectorAll('[data-nav]').forEach(function (navBtn) {
            navBtn.addEventListener('click', function () {
                document.querySelectorAll('[data-nav]').forEach(function (b) { b.classList.remove('active'); });
                navBtn.classList.add('active');
                activeFilter = navBtn.getAttribute('data-nav') || 'all';
                applyEntryFilter();
            });
        });
    })();
</script>
<script src="/cms-editor.js" defer></script>
@endsection
