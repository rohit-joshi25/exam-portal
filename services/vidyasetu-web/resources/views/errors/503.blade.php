<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Service unavailable' }} — Vidyasetu</title>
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
        <p class="text-sm font-semibold uppercase tracking-wider text-orange-700">503</p>
        <h1 class="display mt-2 text-3xl font-semibold">{{ $title ?? 'Portal temporarily unavailable' }}</h1>
        <p class="mt-3 text-sm text-slate-600">{{ $message ?? 'We could not reach the application services. Please try again in a moment.' }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Go back</a>
            <a href="{{ url()->current() }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Retry</a>
        </div>
    </main>
</body>
</html>
