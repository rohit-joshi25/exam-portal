<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Unauthorized' }} — Vidyasetu</title>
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
        <p class="text-sm font-semibold uppercase tracking-wider text-amber-700">401</p>
        <h1 class="display mt-2 text-3xl font-semibold">{{ $title ?? 'Sign in required' }}</h1>
        <p class="mt-3 text-sm text-slate-600">{{ $message ?? 'Your session is missing or expired. Please log in again.' }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Home</a>
            <a href="{{ route('student.login') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Student login</a>
        </div>
    </main>
</body>
</html>
