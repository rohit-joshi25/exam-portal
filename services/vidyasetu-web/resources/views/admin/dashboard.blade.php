@extends('layouts.portal')

@section('title', 'Admin Dashboard')
@section('portal_label', 'Admin')
@section('portal_title', 'Dashboard')
@section('logout_route', route('admin.logout'))

@section('content')
<h1 class="text-2xl font-semibold">Admin dashboard</h1>
<p class="mt-1 text-sm text-slate-500">Aggregated from admin-bff.</p>
@if($dashboard)
    <pre class="mt-6 overflow-auto rounded-xl bg-slate-900 p-4 text-xs text-slate-100">{{ json_encode($dashboard, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
@endif
@endsection
