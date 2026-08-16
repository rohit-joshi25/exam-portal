<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Olympiad Registration')</title>
    @include('partials.favicon', ['useVidyasetuDefault' => true])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .field-input {
            margin-top: 0.375rem;
            width: 100%;
            border-radius: 0.75rem;
            border: 1px solid #cbd5e1;
            background: #fff;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .field-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .field-label { display: block; font-size: 0.875rem; font-weight: 500; color: #334155; }
        .section-card {
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            background: rgba(248, 250, 252, 0.8);
            padding: 1.25rem;
        }
        @media (min-width: 640px) { .section-card { padding: 1.5rem; } }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-100 via-blue-50 to-indigo-100">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:py-10">
        @if(session('success') || session('info') || session('error'))
            <div class="mb-5 rounded-2xl border px-4 py-3 text-sm shadow-sm {{ session('error') ? 'border-red-200 bg-red-50 text-red-700' : 'border-blue-200 bg-white text-blue-800' }}">
                {{ session('success') ?? session('info') ?? session('error') }}
            </div>
        @endif

        @yield('content')

        <p class="mt-8 text-center text-xs text-slate-500">
            Secure olympiad registration powered by {{ config('app.name') }}
        </p>
    </div>
    @stack('scripts')
</body>
</html>
