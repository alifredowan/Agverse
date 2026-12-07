<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · AGverse Admin</title>
    <style>
        :root {
            color-scheme: light;
            --ag-bg: #F2F7F4;
            --ag-surface: #FFFFFF;
            --ag-surface-alt: #E6EFE9;
            --ag-border: #D2DFD7;
            --ag-text: #14201B;
            --ag-muted: #4A6659;
            --ag-forest: #0B3D2E;
            --ag-forest-deep: #06201D;
            --ag-sidebar: #08241F;
            --ag-accent: #2CC56F;
            --ag-lime: #8BC34A;
            --ag-danger: #B91C1C;
            --ag-shadow: 0 1px 3px rgba(6, 32, 29, 0.06), 0 6px 16px rgba(6, 32, 29, 0.04);
        }
        html.dark {
            color-scheme: dark;
            --ag-bg: #021312;
            --ag-surface: #06201D;
            --ag-surface-alt: #0A2B27;
            --ag-border: rgba(172, 213, 209, 0.16);
            --ag-text: #F2F7F4;
            --ag-muted: #96B1AC;
            --ag-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font: 15px/1.5 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--ag-bg);
            color: var(--ag-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a { color: #145B42; text-underline-offset: 0.2em; }
        html.dark a { color: var(--ag-lime); }
        button, input, select, textarea { font: inherit; }
        :focus-visible { outline: 2px solid var(--ag-lime); outline-offset: 2px; }

        /* Top Bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            height: 58px;
            background: var(--ag-forest-deep);
            color: #F2F7F4;
            border-bottom: 1px solid rgba(172, 213, 209, 0.14);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0 1.25rem;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            min-width: 0;
        }
        .menu-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #F2F7F4;
            border-radius: 0.45rem;
            padding: 0.35rem 0.5rem;
            cursor: pointer;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            color: #FFFFFF;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: -0.02em;
            white-space: nowrap;
        }
        .brand-badge {
            width: 2rem;
            height: 2rem;
            border-radius: 9999px;
            background: var(--ag-forest);
            border: 1px solid rgba(139, 195, 74, 0.45);
            display: grid;
            place-items: center;
            padding: 0.3rem;
        }
        .brand span.accent { color: var(--ag-lime); }

        .topbar-search {
            flex: 1;
            max-width: 340px;
            position: relative;
        }
        .topbar-search input {
            width: 100%;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(172, 213, 209, 0.18);
            border-radius: 0.5rem;
            color: #FFFFFF;
            padding: 0.4rem 4.5rem 0.4rem 0.85rem;
            font-size: 0.85rem;
        }
        .topbar-search input::placeholder { color: #96B1AC; }
        .topbar-search kbd {
            position: absolute;
            right: 0.55rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.7rem;
            color: #96B1AC;
            background: rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(172, 213, 209, 0.18);
            border-radius: 0.3rem;
            padding: 0.1rem 0.35rem;
            pointer-events: none;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .top-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.75rem;
            border-radius: 0.45rem;
            border: 1px solid rgba(172, 213, 209, 0.2);
            background: rgba(255, 255, 255, 0.06);
            color: #F2F7F4;
            text-decoration: none;
            font-size: 0.8125rem;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
        }
        .top-pill:hover { background: rgba(255, 255, 255, 0.12); color: #FFFFFF; }
        .topbar-right form { margin: 0; }
        .topbar-right form button {
            padding: 0.4rem 0.75rem;
            border-radius: 0.45rem;
            border: 1px solid rgba(139, 195, 74, 0.35);
            background: rgba(139, 195, 74, 0.14);
            color: var(--ag-lime);
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
        }
        .topbar-right form button:hover {
            background: var(--ag-lime);
            color: var(--ag-forest-deep);
        }

        /* Shell Layout */
        .shell {
            display: grid;
            grid-template-columns: 232px minmax(0, 1fr);
            flex: 1;
        }
        .sidebar {
            background: var(--ag-sidebar);
            color: #D4EBE9;
            border-right: 1px solid rgba(172, 213, 209, 0.12);
            padding: 1rem 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .nav-label {
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7FA098;
            padding: 0.75rem 0.75rem 0.35rem;
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            width: 100%;
            text-align: left;
            padding: 0.58rem 0.75rem;
            border-radius: 0.45rem;
            border: none;
            background: transparent;
            color: #C7DDD8;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
        }
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.07);
            color: #FFFFFF;
        }
        .nav-item.active {
            background: var(--ag-forest);
            color: #FFFFFF;
            box-shadow: inset 3px 0 0 var(--ag-lime);
        }

        .main-content {
            padding: 1.5rem clamp(1rem, 3vw, 2rem) 2.5rem;
            min-width: 0;
        }

        /* Shared CMS Form & Panel Controls */
        h1, h2, p { margin-top: 0; }
        button, .button {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            border: 1px solid var(--ag-border);
            border-radius: 0.45rem;
            background: var(--ag-surface);
            color: var(--ag-text);
            padding: 0.45rem 0.8rem;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s, border-color 0.15s;
        }
        button:hover, .button:hover { background: var(--ag-surface-alt); }
        button:disabled { opacity: 0.5; cursor: default; }
        .primary {
            background: var(--ag-forest);
            border-color: var(--ag-forest);
            color: #FFFFFF;
        }
        .primary:hover {
            background: #10523E;
            border-color: #10523E;
        }
        html.dark .primary {
            background: var(--ag-lime);
            border-color: var(--ag-lime);
            color: var(--ag-forest-deep);
        }
        html.dark .primary:hover {
            background: #9CCC65;
            border-color: #9CCC65;
        }

        input, select, textarea {
            width: 100%;
            border: 1px solid var(--ag-border);
            border-radius: 0.45rem;
            background: var(--ag-surface);
            color: var(--ag-text);
            padding: 0.5rem 0.65rem;
        }
        input[type=checkbox] { width: auto; accent-color: var(--ag-forest); }
        textarea { resize: vertical; min-height: 5rem; }
        label { display: grid; gap: 0.25rem; margin-bottom: 0.8rem; font-size: 0.85rem; font-weight: 600; }
        fieldset {
            border: 1px solid var(--ag-border);
            border-radius: 0.5rem;
            min-width: 0;
            margin: 0 0 1rem;
            padding: 1rem;
        }
        details {
            background: var(--ag-surface);
            border: 1px solid var(--ag-border);
            border-radius: 0.5rem;
            padding: 0.8rem;
            margin-bottom: 0.7rem;
        }
        summary { cursor: pointer; font-weight: 700; }
        details[open] > summary { margin-bottom: 0.75rem; }

        .panel {
            background: var(--ag-surface);
            padding: 1.15rem;
            border: 1px solid var(--ag-border);
            border-radius: 0.65rem;
            box-shadow: var(--ag-shadow);
        }
        .columns {
            display: grid;
            grid-template-columns: minmax(14rem, 1fr) minmax(0, 2.8fr);
            gap: 1.25rem;
            align-items: start;
        }
        .actions { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; margin: 0.75rem 0; }
        .entry-list { display: grid; gap: 0.4rem; }
        .entry-list button {
            text-align: start;
            justify-content: flex-start;
            overflow-wrap: anywhere;
            width: 100%;
        }
        .error { color: var(--ag-danger); white-space: pre-wrap; }
        .muted { color: var(--ag-muted); }
        img, video { max-width: 100%; max-height: 12rem; display: block; margin: 0.5rem 0; border-radius: 0.4rem; }

        /* Dynamic Media Card */
        .media-card {
            margin: 0.35rem 0 1rem;
            padding: 0.9rem;
            border: 1px solid var(--ag-border);
            border-radius: 0.6rem;
            background: var(--ag-surface-alt);
            display: grid;
            grid-template-columns: minmax(140px, 200px) 1fr;
            gap: 1rem;
            align-items: center;
        }
        .media-preview-box {
            position: relative;
            aspect-ratio: 16 / 10;
            border-radius: 0.45rem;
            overflow: hidden;
            background: var(--ag-surface);
            border: 1px solid var(--ag-border);
            display: grid;
            place-items: center;
        }
        .media-preview-box img,
        .media-preview-box video {
            width: 100%;
            height: 100%;
            max-height: none;
            margin: 0;
            object-fit: cover;
            border-radius: 0;
        }
        .media-empty {
            font-size: 0.75rem;
            color: var(--ag-muted);
            text-align: center;
            padding: 0.5rem;
        }
        .media-controls {
            display: grid;
            gap: 0.6rem;
            min-width: 0;
        }
        .media-dropzone {
            position: relative;
            border: 1.5px dashed var(--ag-border);
            border-radius: 0.45rem;
            background: var(--ag-surface);
            padding: 0.6rem 0.85rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ag-text);
            transition: border-color 0.15s, background 0.15s;
        }
        .media-dropzone:hover,
        .media-dropzone.dragover {
            border-color: var(--ag-accent);
            background: rgba(44, 197, 111, 0.08);
        }
        .media-dropzone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .media-row {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        .media-row select { flex: 1; min-width: 0; font-size: 0.82rem; padding: 0.4rem 0.55rem; }
        .media-clear { padding: 0.4rem 0.65rem; font-size: 0.78rem; }
        @media (max-width: 640px) {
            .media-card { grid-template-columns: 1fr; }
        }

        @media (max-width: 900px) {
            .shell { grid-template-columns: 1fr; }
            .menu-toggle { display: inline-flex; }
            .sidebar {
                display: none;
                position: fixed;
                top: 58px;
                left: 0;
                bottom: 0;
                width: 232px;
                z-index: 35;
            }
            .sidebar.open { display: flex; }
            .columns { grid-template-columns: 1fr; }
            .topbar-search { display: none; }
        }
    </style>
    <script>
        (function () {
            if (localStorage.getItem('agverse-admin-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
</head>
<body>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="menu-toggle" id="sidebar-toggle" aria-label="Toggle navigation">☰</button>
        <a href="/admin" class="brand">
            <span class="brand-badge">
                <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
                    <circle cx="20" cy="20" r="18" stroke="#8BC34A" stroke-width="2.5" stroke-dasharray="3 3" />
                    <path d="M12 28C14 20 20 13 28 12C28 20 22 27 12 28Z" fill="#8BC34A" fill-opacity="0.88" />
                    <path d="M14 26C18 24 23 20 26 14" stroke="#06201D" stroke-width="2" stroke-linecap="round" />
                </svg>
            </span>
            <span>AG<span class="accent">verse</span></span>
        </a>
    </div>

    <div class="topbar-search">
        <input type="search" id="admin-search" placeholder="Search entries…" aria-label="Search entries">
        <kbd>Ctrl+K</kbd>
    </div>

    <div class="topbar-right">
        <a href="/" target="_blank" rel="noopener noreferrer" class="top-pill">View website</a>
        <button type="button" class="top-pill" id="theme-toggle" aria-label="Toggle dark mode">◐</button>
        @yield('header')
    </div>
</header>

<div class="shell">
    <aside class="sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <div class="nav-label">Workspace</div>
        <button type="button" class="nav-item active" data-nav="all">Dashboard</button>
        <button type="button" class="nav-item" data-nav="page">Pages</button>
        <button type="button" class="nav-item" data-nav="article">Articles</button>
        <div class="nav-label">System</div>
        <a href="/" target="_blank" rel="noopener noreferrer" class="nav-item">View Website ↗</a>
    </aside>

    <main class="main-content">
        @yield('content')
    </main>
</div>

<script>
    (function () {
        var themeBtn = document.getElementById('theme-toggle');
        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                var isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('agverse-admin-theme', isDark ? 'dark' : 'light');
            });
        }
        var sidebarBtn = document.getElementById('sidebar-toggle');
        var sidebar = document.getElementById('admin-sidebar');
        if (sidebarBtn && sidebar) {
            sidebarBtn.addEventListener('click', function () {
                sidebar.classList.toggle('open');
            });
        }
        var searchInput = document.getElementById('admin-search');
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (searchInput) searchInput.focus();
            }
        });
    })();
</script>
@yield('scripts')
</body>
</html>
