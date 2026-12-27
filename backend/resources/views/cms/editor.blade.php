@extends('cms.layout')
@section('title', 'Content')
@section('account')
<div class="who">
    <span class="avatar" aria-hidden="true">{{ \Illuminate\Support\Str::substr($adminEmail ?? 'A', 0, 1) }}</span>
    <span class="who-text"><strong>{{ $account['role'] === 'admin' ? 'Administrator' : 'Editor' }}</strong><span>{{ $adminEmail }}</span></span>
</div>
<form method="post" action="/admin/logout">@csrf<button type="submit"><svg class="ic"><use href="#i-logout"/></svg>Sign out</button></form>
@endsection
@section('styles')
<style>
    /* ---------- Page head ---------- */
    .page-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
    .page-head h1 { font-size: 1.375rem; font-weight: 700; letter-spacing: -0.015em; line-height: 1.25; display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; }
    .page-head p { margin-top: 0.25rem; color: var(--muted); }
    .page-head .actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .back { display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.5rem; color: var(--muted); font-size: 0.8125rem; font-weight: 500; text-decoration: none; }
    .back:hover { color: var(--text); }

    /* ---------- Cards ---------- */
    .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); min-width: 0; }
    .card + .card { margin-top: 1rem; }
    .card-head { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1.1rem; border-bottom: 1px solid var(--border); }
    .card-head h2 { font-size: 0.9375rem; font-weight: 600; }
    .card-head a { font-size: 0.8125rem; font-weight: 500; text-decoration: none; }
    .card-body { padding: 1.1rem; }
    .card-note { color: var(--muted); font-size: 0.8125rem; margin-top: 0.15rem; font-weight: 400; }

    /* ---------- Summary strip ---------- */
    .strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 1rem; }
    .strip a { padding: 1rem 1.15rem; color: inherit; text-decoration: none; display: grid; gap: 0.1rem; transition: background 0.15s; }
    .strip a + a { border-left: 1px solid var(--border); }
    .strip a:hover { background: var(--surface-2); }
    .strip a:first-child { border-radius: var(--radius) 0 0 var(--radius); }
    .strip a:last-child { border-radius: 0 var(--radius) var(--radius) 0; }
    .strip .k { display: flex; align-items: center; gap: 0.45rem; color: var(--muted); font-size: 0.8125rem; font-weight: 500; }
    .strip .k .ic { width: 16px; height: 16px; }
    .strip .v { font-size: 1.625rem; font-weight: 700; letter-spacing: -0.02em; line-height: 1.3; }
    .strip .s { font-size: 0.8125rem; color: var(--muted); }
    .strip .s b { color: var(--warn-fg); font-weight: 600; }
    .dash-grid { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 1rem; align-items: start; }
    .dash-grid .card + .card { margin-top: 0; }

    /* ---------- Tables ---------- */
    .toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem; padding: 0.75rem 1.1rem; border-bottom: 1px solid var(--border); }
    .search { position: relative; flex: 1 1 240px; max-width: 360px; }
    .search .ic { position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: var(--muted); width: 16px; height: 16px; pointer-events: none; }
    .search input { padding-left: 2.1rem; height: 36px; }
    .toolbar select { width: auto; height: 36px; padding-right: 2rem; }
    .toolbar .tally { margin-left: auto; color: var(--muted); font-size: 0.8125rem; }
    .table-wrap { overflow-x: auto; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { text-align: left; font-size: 0.75rem; font-weight: 600; color: var(--muted); background: var(--surface-2); padding: 0.55rem 1.1rem; border-bottom: 1px solid var(--border); white-space: nowrap; }
    table.data td { padding: 0.7rem 1.1rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
    table.data tr:last-child td { border-bottom: 0; }
    table.data tbody tr { cursor: pointer; transition: background 0.12s; }
    table.data tbody tr:hover { background: var(--surface-2); }
    table.data tbody tr[aria-selected=true] { background: var(--surface-3); }
    table.data .name { font-weight: 600; color: var(--text); }
    table.data .sub { display: block; color: var(--muted); font-size: 0.8125rem; font-weight: 400; }
    table.data .path { font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace; font-size: 0.8125rem; color: var(--text-2); }
    table.data .row-actions { display: flex; gap: 0.25rem; justify-content: flex-end; }
    table.data td.when { white-space: nowrap; color: var(--muted); font-size: 0.8125rem; }
    .clip { display: block; max-width: 34ch; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .empty { padding: 2.5rem 1.5rem; text-align: center; display: grid; justify-items: center; gap: 0.5rem; }
    .empty .ic { width: 28px; height: 28px; color: var(--muted); stroke-width: 1.5; }
    .empty strong { font-weight: 600; }
    .empty p { color: var(--muted); max-width: 46ch; }
    .empty .btn { margin-top: 0.5rem; }

    .feed { list-style: none; margin: 0; padding: 0; }
    .feed li + li { border-top: 1px solid var(--border); }
    .feed a { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 0.15rem 0.75rem; padding: 0.75rem 1.1rem; color: inherit; text-decoration: none; transition: background 0.12s; }
    .feed a:hover { background: var(--surface-2); }
    .feed .t { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .feed .d { color: var(--muted); font-size: 0.8125rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .feed .r { text-align: right; color: var(--muted); font-size: 0.8125rem; white-space: nowrap; }

    /* ---------- Editor ---------- */
    .editor { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 1.25rem; align-items: start; }
    .editor-side { position: sticky; top: 76px; display: grid; gap: 1rem; }
    .editor-side .card + .card { margin-top: 0; }
    .tabs { display: flex; gap: 0.25rem; border-bottom: 1px solid var(--border); margin-bottom: 1rem; }
    .tabs button { position: relative; border: 0; background: none; padding: 0.6rem 0.85rem; font-weight: 600; font-size: 0.875rem; color: var(--muted); cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem; }
    .tabs button:hover { color: var(--text); }
    .tabs button[aria-selected=true] { color: var(--text); }
    .tabs button[aria-selected=true]::after { content: ''; position: absolute; left: 0.6rem; right: 0.6rem; bottom: -1px; height: 2px; border-radius: 2px; background: var(--accent); }
    .tabs .code { font-size: 0.6875rem; font-weight: 600; padding: 0.05rem 0.35rem; border-radius: 4px; background: var(--surface-3); color: var(--muted); }
    .tabs .ar { font-family: 'Tajawal', sans-serif; font-size: 0.9375rem; }

    .field-groups { display: grid; gap: 1.5rem; }
    .field-group + .field-group { padding-top: 1.25rem; border-top: 1px solid var(--border); }
    .field-group h3 { font-size: 0.8125rem; font-weight: 600; margin: 0 0 0.2rem; }
    .field-group > p { font-size: 0.75rem; margin: 0 0 0.75rem; max-width: 70ch; }
    .field-group h3 + .fields { margin-top: 0.6rem; }
    .fields { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.9rem 1rem; }
    .fields > .wide { grid-column: 1 / -1; }
    .field { display: grid; gap: 0.35rem; min-width: 0; }
    .field > span { font-size: 0.8125rem; font-weight: 600; color: var(--text-2); }
    .field.check { display: flex; align-items: center; gap: 0.55rem; }
    .field small { color: var(--muted); font-size: 0.75rem; }

    .group { border-top: 1px solid var(--border); }
    .group:first-child { border-top: 0; }
    .fields > .group { border: 1px solid var(--border); border-radius: 6px; background: var(--surface-2); }
    .group > summary { list-style: none; display: flex; align-items: center; gap: 0.5rem; padding: 0.65rem 0.85rem; cursor: pointer; font-weight: 600; font-size: 0.875rem; user-select: none; }
    .group > summary::-webkit-details-marker { display: none; }
    .group > summary .ic { width: 15px; height: 15px; color: var(--muted); transition: transform 0.2s var(--ease); }
    .group[open] > summary .ic.chev { transform: rotate(90deg); }
    [dir=rtl] .group > summary .ic.chev { transform: scaleX(-1); }
    [dir=rtl] .group[open] > summary .ic.chev { transform: rotate(90deg); }
    .group > summary .meta { margin-left: auto; color: var(--muted); font-weight: 500; font-size: 0.75rem; }
    [dir=rtl] .group > summary .meta { margin-left: 0; margin-right: auto; }
    .group-body { padding: 0.25rem 0.85rem 0.9rem; }
    .group .group { background: var(--surface); }
    .list-actions { display: flex; gap: 0.4rem; margin-top: 0.75rem; }

    .sections { list-style: none; margin: 0; padding: 0; }
    .section { border-top: 1px solid var(--border); }
    .section:first-child { border-top: 0; }
    .section > summary { list-style: none; display: flex; align-items: center; gap: 0.6rem; padding: 0.7rem 1.1rem; cursor: pointer; user-select: none; }
    .section > summary::-webkit-details-marker { display: none; }
    .section > summary:hover { background: var(--surface-2); }
    .section > summary .ic.chev { width: 15px; height: 15px; color: var(--muted); transition: transform 0.2s var(--ease); }
    .section[open] > summary .ic.chev { transform: rotate(90deg); }
    .section .pos { width: 1.6rem; color: var(--muted); font-size: 0.75rem; font-variant-numeric: tabular-nums; }
    .section .title { font-weight: 600; }
    .section.off .title { color: var(--muted); text-decoration: line-through; text-decoration-color: var(--border-strong); }
    .section .tools { margin-left: auto; display: flex; gap: 0.15rem; }
    .section-body { padding: 0.5rem 1.1rem 1.25rem 3.2rem; }
    .add-section { display: flex; gap: 0.5rem; padding: 0.85rem 1.1rem; border-top: 1px solid var(--border); background: var(--surface-2); border-radius: 0 0 var(--radius) var(--radius); }
    .add-section select { max-width: 260px; height: 36px; }

    .publish .card-body { display: grid; gap: 0.75rem; }
    .publish dl { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 0.45rem 0.75rem; font-size: 0.8125rem; }
    .publish dt { color: var(--muted); }
    .publish dd { margin: 0; text-align: right; }
    .publish .row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; }
    .publish .status-line { min-height: 1.25rem; font-size: 0.8125rem; }
    .dirty-note { display: none; align-items: center; gap: 0.4rem; font-size: 0.8125rem; color: var(--warn-fg); font-weight: 500; }
    .dirty-note::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    body.is-dirty .dirty-note { display: inline-flex; }
    .address { display: flex; align-items: center; gap: 0.5rem; font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace; font-size: 0.8125rem; word-break: break-all; }
    .address .ic { color: var(--muted); }

    /* ---------- Media ---------- */
    .media-card { display: grid; grid-template-columns: 168px minmax(0, 1fr); gap: 0.9rem; align-items: center; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; background: var(--surface-2); }
    .media-preview { aspect-ratio: 16 / 10; border-radius: 4px; overflow: hidden; background: var(--surface-3); display: grid; place-items: center; }
    .media-preview img, .media-preview video { width: 100%; height: 100%; object-fit: cover; display: block; }
    .media-preview span { font-size: 0.75rem; color: var(--muted); padding: 0.5rem; text-align: center; }
    .media-controls { display: grid; gap: 0.5rem; min-width: 0; }
    .dropzone { position: relative; display: flex; align-items: center; gap: 0.5rem; padding: 0.55rem 0.75rem; border: 1px dashed var(--border-strong); border-radius: 6px; background: var(--surface); font-size: 0.8125rem; font-weight: 600; cursor: pointer; transition: border-color 0.15s, background 0.15s; }
    .dropzone .ic { color: var(--muted); }
    .dropzone:hover, .dropzone.over { border-color: var(--accent); background: var(--ok-bg); }
    .dropzone input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
    .media-row { display: flex; gap: 0.5rem; }
    .media-row select { flex: 1; min-width: 0; height: 32px; padding: 0 0.5rem; font-size: 0.8125rem; }

    /* ---------- Inbox ---------- */
    .inbox { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 1rem; align-items: start; }
    .inbox .card + .card { margin-top: 0; }
    .detail { position: sticky; top: 76px; }
    .detail h2 { font-size: 1rem; font-weight: 600; }
    .detail dl { margin: 0; display: grid; gap: 0.85rem; }
    .detail dt { font-size: 0.75rem; font-weight: 600; color: var(--muted); margin-bottom: 0.1rem; }
    .detail dd { margin: 0; overflow-wrap: anywhere; }
    .detail .msg { white-space: pre-wrap; line-height: 1.6; padding: 0.75rem; background: var(--surface-2); border: 1px solid var(--border); border-radius: 6px; }
    .stage-tabs { display: flex; gap: 0.15rem; padding: 0 0.75rem; border-bottom: 1px solid var(--border); overflow-x: auto; scrollbar-width: none; }
    .stage-tabs button { position: relative; flex: none; border: 0; background: none; padding: 0.7rem 0.6rem; font-size: 0.8125rem; font-weight: 600; color: var(--muted); cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem; white-space: nowrap; }
    .stage-tabs button:hover { color: var(--text); }
    .stage-tabs button[aria-selected=true] { color: var(--text); }
    .stage-tabs button[aria-selected=true]::after { content: ''; position: absolute; left: 0.6rem; right: 0.6rem; bottom: -1px; height: 2px; background: var(--accent); border-radius: 2px; }
    .stage-tabs .num { font-size: 0.6875rem; font-weight: 600; min-width: 1.25rem; padding: 0.05rem 0.35rem; border-radius: 999px; background: var(--surface-3); color: var(--text-2); text-align: center; }
    table.data tr.unread .name { font-weight: 700; }
    table.data .dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--accent); margin-right: 0.45rem; vertical-align: 0.1em; }
    .detail .review { display: grid; gap: 0.55rem; border-bottom: 1px solid var(--border); background: var(--surface-2); }
    .review-label { display: flex; justify-content: space-between; gap: 0.75rem; font-size: 0.75rem; font-weight: 600; }
    .review-label .muted { font-weight: 400; text-align: right; }
    .review-label + .review-label, .stages + .review-label { margin-top: 0.4rem; }
    .stages { display: flex; flex-wrap: wrap; gap: 0.35rem; }
    .stages button { height: 30px; padding: 0 0.7rem; border: 1px solid var(--border); border-radius: 999px; background: var(--surface); font-size: 0.75rem; font-weight: 600; color: var(--text-2); cursor: pointer; transition: background 0.12s, border-color 0.12s; }
    .stages button:hover:not(:disabled) { border-color: var(--border-strong); color: var(--text); }
    .stages button:disabled { opacity: 0.6; cursor: progress; }
    .stages button.on { border-color: transparent; background: var(--surface-3); color: var(--text); }
    .stages button.on.ok { background: var(--ok-bg); color: var(--ok-fg); }
    .stages button.on.warn { background: var(--warn-bg); color: var(--warn-fg); }
    .stages button.on.info { background: var(--info-bg); color: var(--info-fg); }
    .detail .review textarea { min-height: 4.5rem; background: var(--surface); }
    .note-actions { display: flex; justify-content: flex-end; }
    .detail .contact-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; padding: 0.85rem 1.1rem; border-top: 1px solid var(--border); }

    @media (max-width: 1480px) and (min-width: 1181px) {
        .inbox .hide-md { display: none; }
    }
    @media (max-width: 1180px) {
        .inbox { grid-template-columns: 1fr; }
        .detail { position: static; }
    }
    @media (max-width: 1080px) {
        .editor { grid-template-columns: 1fr; }
        .editor-side { position: static; order: -1; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .dash-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 720px) {
        .strip { grid-template-columns: 1fr 1fr; }
        .strip a:nth-child(3) { border-left: 0; }
        .strip a:nth-child(n+3) { border-top: 1px solid var(--border); }
        .strip a { border-radius: 0 !important; }
        .section-body { padding-left: 1.1rem; }
        .section .pos { display: none; }
        .media-card { grid-template-columns: 1fr; }
        table.data .hide-sm { display: none; }
    }
</style>
@endsection
@section('content')
<div id="view" aria-live="polite"></div>
<noscript><p class="error">The admin panel needs JavaScript enabled.</p></noscript>
@endsection
@section('scripts')
<script>
    window.cms = {
        entries: {{ Illuminate\Support\Js::from($entries) }},
        files: {{ Illuminate\Support\Js::from($files) }},
        templates: {{ Illuminate\Support\Js::from($templates) }},
        settingsTemplate: {{ Illuminate\Support\Js::from($settingsTemplate) }},
        account: {{ Illuminate\Support\Js::from($account) }},
        audits: {{ Illuminate\Support\Js::from($audits) }},
        messages: {{ Illuminate\Support\Js::from($messages) }},
    };
</script>
<script src="/cms-editor.js" defer></script>
@endsection
