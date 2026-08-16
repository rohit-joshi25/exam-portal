<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Vidyasetu')</title>
    @include('partials.favicon', ['useVidyasetuDefault' => true])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;700&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#0f172a; --accent:#0d9488; --sand:#f8fafc; }
        body { font-family: 'DM Sans', system-ui, sans-serif; color: var(--ink); background: var(--sand); }
        .display { font-family: 'Fraunces', Georgia, serif; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen">
    <header class="border-b border-slate-200/80 bg-white/80 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <a href="{{ route('welcome') }}" class="display text-xl font-semibold tracking-tight text-slate-900">Vidyasetu</a>
            <nav class="flex flex-wrap gap-4 text-sm text-slate-600">
                <a class="hover:text-teal-700" href="{{ route('welcome') }}">Home</a>
                <a class="hover:text-teal-700" href="{{ route('documentation.index') }}">Docs</a>
                <a class="hover:text-teal-700" href="{{ route('e-leaning') }}">E-Learning</a>
                <a class="hover:text-teal-700" href="{{ route('request.demo') }}">Demo</a>
                <a class="hover:text-teal-700" href="{{ route('olympiad.status.check') }}">Olympiad status</a>
                <a class="hover:text-teal-700" href="{{ route('student.login') }}">Student</a>
                <a class="hover:text-teal-700" href="{{ route('admin.login') }}">Admin</a>
                <a class="hover:text-teal-700" href="{{ route('superadmin.login') }}">SuperAdmin</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-10">
        @if(session('error'))
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
