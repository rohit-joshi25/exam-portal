<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Error') · {{ config('app.name', 'VidyaSetu') }}</title>
    @include('partials.favicon', ['useVidyasetuDefault' => true])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #092472;
            --deep-navy: #061b5b;
            --red: #c92e3b;
            --ink: #292d2e;
            --muted: #60666b;
            --line: #d8e1e5;
            --pale: #eef8fb;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: Inter, system-ui, sans-serif;
            color: var(--ink);
            background: linear-gradient(180deg, #f8fbfc 0%, #fff 40%);
        }
        .error-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
        }
        .error-card {
            width: min(520px, 100%);
            text-align: center;
            padding: 40px 32px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 12px 40px rgba(9, 36, 114, 0.08);
        }
        .error-code {
            margin: 0;
            font: 700 72px/1 "Libre Baskerville", Georgia, serif;
            color: var(--navy);
            letter-spacing: -0.02em;
        }
        .error-title {
            margin: 12px 0 0;
            font-size: 22px;
            font-weight: 700;
            color: var(--deep-navy);
        }
        .error-message {
            margin: 12px auto 0;
            max-width: 380px;
            font-size: 15px;
            line-height: 1.65;
            color: var(--muted);
        }
        .error-actions {
            margin-top: 28px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: filter .15s ease, transform .15s ease;
        }
        .btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
        .btn-primary { background: var(--navy); color: #fff; }
        .btn-secondary {
            background: #fff;
            color: var(--navy);
            border: 1px solid var(--line);
        }
        .error-footer {
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
            border-top: 1px solid var(--line);
            background: var(--pale);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            font-weight: 700;
            font-size: 18px;
            color: var(--navy);
        }
        .brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--red);
        }
    </style>
</head>
<body>
    <div class="error-shell">
        <div class="error-card">
            <div class="brand"><span class="brand-dot"></span> {{ config('app.name', 'VidyaSetu') }}</div>
            @yield('content')
        </div>
    </div>
    <footer class="error-footer">
        &copy; {{ date('Y') }} {{ config('app.name', 'VidyaSetu') }}. All rights reserved.
    </footer>
</body>
</html>
