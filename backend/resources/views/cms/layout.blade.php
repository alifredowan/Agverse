<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · AGverse Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('agverse-admin-theme') === 'dark') document.documentElement.classList.add('dark');
    </script>
    <style>
        :root {
            color-scheme: light;
            --bg: #F3F6F4;
            --surface: #FFFFFF;
            --surface-2: #F7FAF8;
            --surface-3: #EDF3EF;
            --border: #DCE5E0;
            --border-strong: #C3D2CA;
            --text: #13201B;
            --text-2: #34483F;
            --muted: #566C62;
            --primary: #0E4D3A;
            --primary-hover: #0B3D2E;
            --on-primary: #FFFFFF;
            --accent: #2CC56F;
            --link: #0E6B48;
            --danger: #B42318;
            --danger-bg: #FDECEA;
            --ok-bg: #E2F5EA;   --ok-fg: #11633A;
            --warn-bg: #FBF0DA; --warn-fg: #7D5208;
            --info-bg: #E1F0EE; --info-fg: #1D5C55;
            --idle-bg: #EDF1EF; --idle-fg: #4A5E55;
            --shadow-sm: 0 1px 2px rgba(6, 32, 29, 0.06);
            --shadow: 0 1px 2px rgba(6, 32, 29, 0.05), 0 4px 14px rgba(6, 32, 29, 0.05);
            --side: #06201D;
            --side-text: #C5D9D4;
            --side-muted: #84A49C;
            --side-hover: rgba(255, 255, 255, 0.06);
            --side-active: rgba(44, 197, 111, 0.14);
            --ease: cubic-bezier(0.16, 1, 0.3, 1);
            --radius: 8px;
        }
        html.dark {
            color-scheme: dark;
            --bg: #021312;
            --surface: #06201D;
            --surface-2: #0A2724;
            --surface-3: #0D302C;
            --border: rgba(172, 213, 209, 0.14);
            --border-strong: rgba(172, 213, 209, 0.28);
            --text: #EAF3F1;
            --text-2: #CBDDD9;
            --muted: #96B1AC;
            --primary: #2CC56F;
            --primary-hover: #45D383;
            --on-primary: #03140F;
            --link: #6FDB9E;
            --danger: #F4877C;
            --danger-bg: rgba(244, 135, 124, 0.12);
            --ok-bg: rgba(44, 197, 111, 0.14);  --ok-fg: #7BE2A6;
            --warn-bg: rgba(228, 182, 92, 0.14); --warn-fg: #EBC77E;
            --info-bg: rgba(172, 213, 209, 0.12); --info-fg: #ACD5D1;
            --idle-bg: rgba(172, 213, 209, 0.08); --idle-fg: #A9C0BB;
            --shadow-sm: none;
            --shadow: 0 1px 2px rgba(0, 0, 0, 0.3), 0 6px 18px rgba(0, 0, 0, 0.25);
            --side: #010D0C;
            --side-hover: rgba(172, 213, 209, 0.06);
        }

        * { box-sizing: border-box; }
        html { scrollbar-color: var(--border-strong) transparent; }
        body {
            margin: 0;
            font: 14px/1.5 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-feature-settings: 'cv11', 'ss01';
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        [dir=rtl], [dir=rtl] input, [dir=rtl] textarea { font-family: 'Tajawal', 'Inter', sans-serif; }
        ::selection { background: rgba(44, 197, 111, 0.28); }
        a { color: var(--link); text-underline-offset: 0.2em; }
        button, input, select, textarea { font: inherit; color: inherit; }
        :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        h1, h2, h3, p { margin: 0; }
        [hidden] { display: none !important; }

        .ic { width: 18px; height: 18px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.75; stroke-linecap: round; stroke-linejoin: round; }
        .ic-sm { width: 15px; height: 15px; }

        /* ---------- Shell ---------- */
        .shell { display: grid; grid-template-columns: 248px minmax(0, 1fr); min-height: 100vh; }
        .sidebar {
            position: sticky; top: 0; height: 100vh;
            background: var(--side); color: var(--side-text);
            display: flex; flex-direction: column;
            overflow-y: auto;
        }
        .brand {
            display: flex; align-items: center; gap: 0.65rem;
            height: 60px; padding: 0 1.25rem;
            color: #FFFFFF; text-decoration: none;
            border-bottom: 1px solid rgba(172, 213, 209, 0.1);
        }
        .brand svg { width: 30px; height: 30px; flex: none; }
        .brand b { font-size: 1.05rem; font-weight: 700; letter-spacing: -0.02em; }
        .brand b span { color: #8BC34A; }
        .brand small { display: block; font-size: 0.6875rem; color: var(--side-muted); font-weight: 500; line-height: 1.2; }
        .nav { padding: 1rem 0.75rem; display: grid; gap: 2px; }
        .nav-group { font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--side-muted); padding: 1rem 0.75rem 0.4rem; }
        .nav-group:first-child { padding-top: 0.25rem; }
        .nav a {
            display: flex; align-items: center; gap: 0.7rem;
            padding: 0.55rem 0.75rem; border-radius: 6px;
            color: var(--side-text); text-decoration: none; font-weight: 500;
            transition: background 0.15s, color 0.15s;
        }
        .nav a .ic { color: var(--side-muted); transition: color 0.15s; }
        .nav a:hover { background: var(--side-hover); color: #FFFFFF; }
        .nav a:hover .ic { color: var(--side-text); }
        .nav a[aria-current=page] { background: var(--side-active); color: #FFFFFF; }
        .nav a[aria-current=page] .ic { color: var(--accent); }
        .nav .count {
            margin-left: auto; min-width: 1.4rem; padding: 0 0.4rem;
            border-radius: 999px; background: rgba(172, 213, 209, 0.12);
            color: var(--side-text); font-size: 0.75rem; font-weight: 600; text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .nav .count.hot { background: var(--accent); color: #03140F; }
        .side-foot { margin-top: auto; padding: 0.75rem; border-top: 1px solid rgba(172, 213, 209, 0.1); }
        .who { display: flex; align-items: center; gap: 0.65rem; padding: 0.5rem 0.5rem 0.75rem; min-width: 0; }
        .avatar {
            width: 32px; height: 32px; border-radius: 50%; flex: none;
            display: grid; place-items: center;
            background: #0F3833; color: #ACD5D1; font-weight: 600; font-size: 0.8125rem; text-transform: uppercase;
        }
        .who-text { min-width: 0; }
        .who-text strong { display: block; color: #FFFFFF; font-size: 0.8125rem; font-weight: 600; }
        .who-text span { display: block; color: var(--side-muted); font-size: 0.75rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .side-foot form { margin: 0; }
        .side-foot button {
            width: 100%; display: flex; align-items: center; gap: 0.7rem;
            padding: 0.5rem 0.75rem; border-radius: 6px; border: 0; background: transparent;
            color: var(--side-text); font-weight: 500; cursor: pointer; text-align: left;
        }
        .side-foot button:hover { background: var(--side-hover); color: #FFFFFF; }

        .main { min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            position: sticky; top: 0; z-index: 20;
            height: 60px; display: flex; align-items: center; gap: 0.75rem;
            padding: 0 clamp(1rem, 3vw, 2rem);
            background: color-mix(in srgb, var(--surface) 92%, transparent);
            backdrop-filter: saturate(1.4) blur(10px);
            border-bottom: 1px solid var(--border);
        }
        .crumbs { display: flex; align-items: center; gap: 0.4rem; min-width: 0; font-size: 0.8125rem; color: var(--muted); }
        .crumbs a { color: var(--muted); text-decoration: none; }
        .crumbs a:hover { color: var(--text); }
        .crumbs .ic { width: 14px; height: 14px; opacity: 0.6; }
        .crumbs [aria-current] { color: var(--text); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .top-actions { margin-left: auto; display: flex; align-items: center; gap: 0.4rem; }
        .topbar .menu-toggle { display: none; }
        .content { padding: 1.5rem clamp(1rem, 3vw, 2rem) 3rem; width: 100%; max-width: 1360px; }

        /* ---------- Controls ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            height: 36px; padding: 0 0.85rem;
            border: 1px solid var(--border-strong); border-radius: 6px;
            background: var(--surface); color: var(--text);
            font-size: 0.8125rem; font-weight: 600; white-space: nowrap;
            text-decoration: none; cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: background 0.15s, border-color 0.15s, color 0.15s;
        }
        .btn:hover { background: var(--surface-3); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn.primary { background: var(--primary); border-color: var(--primary); color: var(--on-primary); }
        .btn.primary:hover:not(:disabled) { background: var(--primary-hover); border-color: var(--primary-hover); }
        .btn.ghost { border-color: transparent; background: transparent; box-shadow: none; color: var(--text-2); }
        .btn.ghost:hover:not(:disabled) { background: var(--surface-3); color: var(--text); }
        .btn.danger { color: var(--danger); }
        .btn.danger:hover:not(:disabled) { background: var(--danger-bg); }
        .btn.icon { width: 34px; height: 34px; padding: 0; }
        .btn.sm { height: 30px; padding: 0 0.6rem; font-size: 0.75rem; }
        .btn.sm.icon { width: 30px; }
        .btn.block { width: 100%; }

        input, select, textarea {
            width: 100%;
            border: 1px solid var(--border-strong); border-radius: 6px;
            background: var(--surface); color: var(--text);
            padding: 0.5rem 0.7rem; font-size: 0.875rem;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        input:hover, select:hover, textarea:hover { border-color: var(--muted); }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(44, 197, 111, 0.18); }
        input::placeholder, textarea::placeholder { color: var(--muted); }
        input[type=checkbox] { width: 18px; height: 18px; padding: 0; accent-color: var(--primary); box-shadow: none; }
        textarea { resize: vertical; min-height: 6rem; line-height: 1.55; }

        .badge {
            display: inline-flex; align-items: center; gap: 0.35rem;
            padding: 0.15rem 0.55rem; border-radius: 999px;
            font-size: 0.75rem; font-weight: 600; white-space: nowrap;
            background: var(--idle-bg); color: var(--idle-fg);
        }
        .badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .badge.ok { background: var(--ok-bg); color: var(--ok-fg); }
        .badge.warn { background: var(--warn-bg); color: var(--warn-fg); }
        .badge.info { background: var(--info-bg); color: var(--info-fg); }

        .muted { color: var(--muted); }
        .error { color: var(--danger); white-space: pre-wrap; }
        .num { font-variant-numeric: tabular-nums; }

        @media (max-width: 960px) {
            .shell { grid-template-columns: 1fr; }
            .sidebar {
                position: fixed; inset: 0 auto 0 0; width: 272px; z-index: 50;
                transform: translateX(-100%); transition: transform 0.25s var(--ease);
            }
            body.nav-open .sidebar { transform: none; box-shadow: 0 0 40px rgba(0, 0, 0, 0.35); }
            .scrim { position: fixed; inset: 0; z-index: 45; background: rgba(2, 19, 18, 0.45); }
            .topbar .menu-toggle { display: inline-flex; }
            .top-actions .label { display: none; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
    @yield('styles')
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></symbol>
    <symbol id="i-page" viewBox="0 0 24 24"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h8M8 17h5"/></symbol>
    <symbol id="i-article" viewBox="0 0 24 24"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></symbol>
    <symbol id="i-settings" viewBox="0 0 24 24"><path d="M20 7h-9M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/></symbol>
    <symbol id="i-sprout" viewBox="0 0 24 24"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4.3a4 4 0 0 1 0 7.4M22 21a7 7 0 0 0-4-6.3"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></symbol>
    <symbol id="i-mail" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></symbol>
    <symbol id="i-external" viewBox="0 0 24 24"><path d="M15 3h6v6M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
    <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2m-7.07-17.07 1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></symbol>
    <symbol id="i-moon" viewBox="0 0 24 24"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></symbol>
    <symbol id="i-edit" viewBox="0 0 24 24"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-eye-off" viewBox="0 0 24 24"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
    <symbol id="i-back" viewBox="0 0 24 24"><path d="m12 19-7-7 7-7M19 12H5"/></symbol>
    <symbol id="i-up" viewBox="0 0 24 24"><path d="m5 12 7-7 7 7M12 19V5"/></symbol>
    <symbol id="i-down" viewBox="0 0 24 24"><path d="M12 5v14m7-7-7 7-7-7"/></symbol>
    <symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></symbol>
    <symbol id="i-copy" viewBox="0 0 24 24"><rect x="8" y="8" width="14" height="14" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></symbol>
    <symbol id="i-upload" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5M12 3v12"/></symbol>
    <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20M2 12h20"/></symbol>
    <symbol id="i-phone" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/></symbol>
</svg>

<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
        <a href="#/dashboard" class="brand">
            <svg viewBox="0 0 40 40" fill="none" aria-hidden="true">
                <circle cx="20" cy="20" r="18" stroke="#8BC34A" stroke-width="2" stroke-dasharray="3 3"/>
                <path d="M12 28C14 20 20 13 28 12C28 20 22 27 12 28Z" fill="#8BC34A" fill-opacity="0.9"/>
                <path d="M14 26C18 24 23 20 26 14" stroke="#06201D" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span><b>AG<span>verse</span></b><small>Content admin</small></span>
        </a>
        <nav class="nav" id="nav">
            <div class="nav-group">Content</div>
            <a href="#/dashboard" data-route="dashboard"><svg class="ic"><use href="#i-dashboard"/></svg>Dashboard</a>
            <a href="#/pages" data-route="pages"><svg class="ic"><use href="#i-page"/></svg>Pages</a>
            <a href="#/articles" data-route="articles"><svg class="ic"><use href="#i-article"/></svg>Articles</a>
            @can('admin')
            <a href="#/settings" data-route="settings"><svg class="ic"><use href="#i-settings"/></svg>Site settings</a>
            <div class="nav-group">Inbox</div>
            <a href="#/audits" data-route="audits"><svg class="ic"><use href="#i-sprout"/></svg>Audit requests<span class="count num" data-count="audits"></span></a>
            <a href="#/messages" data-route="messages"><svg class="ic"><use href="#i-mail"/></svg>Messages<span class="count num" data-count="messages"></span></a>
            @endcan
            <div class="nav-group">Account</div>
            @can('admin')
            <a href="#/users" data-route="users"><svg class="ic"><use href="#i-users"/></svg>Team</a>
            @endcan
            <a href="#/security" data-route="security"><svg class="ic"><use href="#i-lock"/></svg>Account security</a>
        </nav>
        <div class="side-foot">
            @yield('account')
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="btn icon ghost menu-toggle" id="menu-toggle" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar"><svg class="ic"><use href="#i-menu"/></svg></button>
            <nav class="crumbs" id="crumbs" aria-label="Breadcrumb"></nav>
            <div class="top-actions">
                <a href="/" target="_blank" rel="noopener noreferrer" class="btn ghost"><svg class="ic ic-sm"><use href="#i-external"/></svg><span class="label">View website</span></a>
                <button type="button" class="btn icon ghost" id="theme-toggle" aria-label="Switch to dark theme"><svg class="ic"><use href="#i-moon"/></svg></button>
            </div>
        </header>
        <main class="content" id="content">
            @yield('content')
        </main>
    </div>
</div>
<div class="scrim" id="scrim" hidden></div>

<script>
    (function () {
        var root = document.documentElement;
        var themeBtn = document.getElementById('theme-toggle');
        function syncTheme() {
            var dark = root.classList.contains('dark');
            themeBtn.querySelector('use').setAttribute('href', dark ? '#i-sun' : '#i-moon');
            themeBtn.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
        }
        themeBtn.addEventListener('click', function () {
            var dark = root.classList.toggle('dark');
            localStorage.setItem('agverse-admin-theme', dark ? 'dark' : 'light');
            syncTheme();
        });
        syncTheme();

        var toggle = document.getElementById('menu-toggle');
        var scrim = document.getElementById('scrim');
        function setNav(open) {
            document.body.classList.toggle('nav-open', open);
            scrim.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
        }
        toggle.addEventListener('click', function () { setNav(!document.body.classList.contains('nav-open')); });
        scrim.addEventListener('click', function () { setNav(false); });
        document.getElementById('sidebar').addEventListener('click', function (e) { if (e.target.closest('a')) setNav(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
    })();
</script>
@yield('scripts')
</body>
</html>
