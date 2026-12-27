<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · AGverse Admin</title>
    <style>
        :root {
            color-scheme: dark;
            --ag-deep: #06201D;
            --ag-forest: #0B3D2E;
            --ag-surface: #0D2B24;
            --ag-border: rgba(172, 213, 209, 0.18);
            --ag-accent: #8BC34A;
            --ag-accent-hover: #9CCC65;
            --ag-text: #F2F7F4;
            --ag-muted: #96B1AC;
            --ag-danger: #F87171;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--ag-deep);
            color: var(--ag-text);
            display: grid;
            grid-template-columns: minmax(320px, 460px) 1fr;
        }
        .login-pane {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem clamp(1.75rem, 4vw, 3.5rem);
            background: var(--ag-deep);
            border-right: 1px solid var(--ag-border);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--ag-text);
            margin-bottom: 2.25rem;
        }
        .brand-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 9999px;
            background: var(--ag-forest);
            border: 1px solid rgba(139, 195, 74, 0.45);
            display: grid;
            place-items: center;
            padding: 0.45rem;
        }
        .brand-name {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .brand-name span { color: var(--ag-accent); }
        h1 {
            margin: 0 0 0.4rem;
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: -0.01em;
        }
        .subtitle {
            margin: 0 0 1.75rem;
            font-size: 0.875rem;
            color: var(--ag-muted);
        }
        .error {
            background: rgba(248, 113, 113, 0.12);
            border: 1px solid rgba(248, 113, 113, 0.35);
            color: #FCA5A5;
            padding: 0.7rem 0.9rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
        }
        .field {
            margin-bottom: 1.15rem;
        }
        label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--ag-text);
            margin-bottom: 0.45rem;
        }
        label .req { color: var(--ag-accent); }
        .input-wrap {
            position: relative;
        }
        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 0.7rem 0.9rem;
            border-radius: 0.5rem;
            border: 1px solid var(--ag-border);
            background: var(--ag-surface);
            color: var(--ag-text);
            font: inherit;
            font-size: 0.9375rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            outline: none;
            border-color: var(--ag-accent);
            box-shadow: 0 0 0 3px rgba(139, 195, 74, 0.18);
        }
        .pw-input { padding-right: 2.75rem !important; }
        .pw-toggle {
            position: absolute;
            right: 0.6rem;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: var(--ag-muted);
            cursor: pointer;
            padding: 0.25rem;
            display: grid;
            place-items: center;
            border-radius: 0.35rem;
        }
        .pw-toggle:hover { color: var(--ag-text); }
        .remember-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0.25rem 0 1.5rem;
            font-size: 0.85rem;
            color: var(--ag-muted);
            cursor: pointer;
        }
        .remember-row input {
            accent-color: var(--ag-accent);
            width: 1rem;
            height: 1rem;
            cursor: pointer;
        }
        .submit-btn {
            width: 100%;
            padding: 0.78rem 1rem;
            border: none;
            border-radius: 0.5rem;
            background: var(--ag-accent);
            color: var(--ag-deep);
            font: inherit;
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: background 0.2s, transform 0.15s;
        }
        .submit-btn:hover { background: var(--ag-accent-hover); }
        .submit-btn:active { transform: translateY(1px); }
        .visual-pane {
            position: relative;
            overflow: hidden;
            background: #06201D;
            display: flex;
            align-items: flex-end;
            padding: 2.5rem;
        }
        .visual-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }
        .visual-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(6, 32, 29, 0.58) 0%, rgba(11, 61, 46, 0.25) 100%);
        }
        .visual-caption {
            position: relative;
            z-index: 1;
            background: rgba(6, 32, 29, 0.78);
            backdrop-filter: blur(10px);
            border: 1px solid var(--ag-border);
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            max-width: 26rem;
        }
        .visual-caption strong {
            display: block;
            font-size: 0.95rem;
            color: var(--ag-accent);
            margin-bottom: 0.2rem;
        }
        .visual-caption span {
            font-size: 0.82rem;
            color: var(--ag-muted);
            line-height: 1.45;
        }
        @media (max-width: 820px) {
            body { grid-template-columns: 1fr; }
            .visual-pane { display: none; }
            .login-pane { border-right: none; }
        }
    </style>
</head>
<body>
    <section class="login-pane">
        <a href="/" class="brand" aria-label="AGverse">
            <div class="brand-icon">
                <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
                    <circle cx="20" cy="20" r="18" stroke="#8BC34A" stroke-width="2.5" stroke-dasharray="3 3" />
                    <path d="M12 28C14 20 20 13 28 12C28 20 22 27 12 28Z" fill="#8BC34A" fill-opacity="0.88" />
                    <path d="M14 26C18 24 23 20 26 14" stroke="#06201D" stroke-width="2" stroke-linecap="round" />
                </svg>
            </div>
            <span class="brand-name">AG<span>verse</span></span>
        </a>

        @isset($challenge)
        <h1>Enter your code</h1>
        <p class="subtitle">Open your authenticator app and type the 6-digit code. You can also use a recovery code.</p>
        @else
        <h1>Sign In Below</h1>
        <p class="subtitle">Access the AGverse content &amp; operations console.</p>
        @endisset

        @if ($errors->any())
            <div class="error" role="alert">{{ $errors->first() }}</div>
        @endif

        @isset($challenge)
        <form action="/admin/two-factor" method="post">
            @csrf
            <div class="field">
                <label for="code">Code <span class="req">*</span></label>
                <input id="code" name="code" type="text" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" maxlength="20" placeholder="123456" required autofocus>
            </div>
            <button type="submit" class="submit-btn"><span>Continue</span></button>
            <p class="subtitle" style="margin-top:1.25rem"><a href="/admin/login" style="color:inherit">Use a different account</a></p>
        </form>
        @else
        <form action="/admin/login" method="post">
            @csrf
            <div class="field">
                <label for="email">Email <span class="req">*</span></label>
                <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" placeholder="admin@agverse.ai" required autofocus>
            </div>

            <div class="field">
                <label for="password">Password <span class="req">*</span></label>
                <div class="input-wrap">
                    <input id="password" class="pw-input" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required>
                    <button type="button" class="pw-toggle" id="toggle-pw" aria-label="Show password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <label class="remember-row">
                <input type="checkbox" name="remember">
                <span>Remember me</span>
            </label>

            <button type="submit" class="submit-btn">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                <span>Sign in</span>
            </button>
        </form>
        @endisset
    </section>

    <aside class="visual-pane" aria-hidden="true">
        <img class="visual-bg" src="/images/hero-farm.jpg" onerror="this.onerror=null;this.src='/assets/banner-img.jpeg';" alt="">
        <div class="visual-overlay"></div>
        <div class="visual-caption">
            <strong>AGverse · Autonomous Agronomy OS</strong>
            <span>Manage pages, field insights, and site configuration from one unified console.</span>
        </div>
    </aside>

    <script>
        (function () {
            var btn = document.getElementById('toggle-pw');
            var input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                var isPw = input.type === 'password';
                input.type = isPw ? 'text' : 'password';
                btn.setAttribute('aria-label', isPw ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</body>
</html>
