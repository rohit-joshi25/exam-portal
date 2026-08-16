<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Forbidden' }} — Vidyasetu</title>
    @include('partials.favicon', ['useVidyasetuDefault' => true])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Fraunces:opsz,wght@9..144,600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', system-ui, sans-serif; }
        .display { font-family: 'Fraunces', Georgia, serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center px-4 text-center">
        <p class="text-sm font-semibold uppercase tracking-wider text-rose-700">403</p>
        <h1 class="display mt-2 text-3xl font-semibold">{{ $title ?? 'Access denied' }}</h1>
        <p class="mt-3 text-sm text-slate-600">{{ $message ?? 'You do not have permission to view this page.' }}</p>
        <div class="mt-8">
            <a href="{{ url('/') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Back to home</a>
        </div>
    </main>
</body>
</html>
