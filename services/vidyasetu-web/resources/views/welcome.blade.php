@extends('layouts.marketing')

@section('title', 'Vidyasetu Web')

@section('content')
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-teal-900 px-8 py-16 text-white shadow-xl">
    <div class="relative z-10 max-w-xl">
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-teal-200/90">Port 3013</p>
        <h1 class="display mt-3 text-4xl font-bold leading-tight sm:text-5xl">Vidyasetu Web</h1>
        <p class="mt-4 text-base text-slate-200/90">Laravel Blade UI. Portals talk to BFFs — not domain micros directly.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('student.login') }}" class="rounded-xl bg-teal-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-400">Student login</a>
            <a href="{{ route('admin.login') }}" class="rounded-xl bg-white/10 px-5 py-2.5 text-sm font-semibold ring-1 ring-white/30 hover:bg-white/15">Admin</a>
            <a href="{{ route('superadmin.login') }}" class="rounded-xl bg-white/10 px-5 py-2.5 text-sm font-semibold ring-1 ring-white/30 hover:bg-white/15">SuperAdmin</a>
        </div>
    </div>
</section>

<section class="mt-10 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-sm font-semibold text-slate-800">Student BFF</div>
        <div class="mt-1 font-mono text-xs text-slate-500">:3015</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-sm font-semibold text-slate-800">Admin BFF</div>
        <div class="mt-1 font-mono text-xs text-slate-500">:3016</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-sm font-semibold text-slate-800">SuperAdmin BFF</div>
        <div class="mt-1 font-mono text-xs text-slate-500">:3017</div>
    </div>
</section>
@endsection
