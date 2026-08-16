<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Vidyasetu</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'DM Sans',system-ui,sans-serif}</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div>
                <div class="text-xs uppercase tracking-wide text-slate-400">@yield('portal_label')</div>
                <div class="font-semibold">@yield('portal_title', 'Portal')</div>
            </div>
            <form method="POST" action="@yield('logout_route')">
                @csrf
                <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Logout</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
        @if(!empty($error))
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $error }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
