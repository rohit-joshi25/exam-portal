@extends('errors.layout')

@section('title', 'Access denied')

@section('content')
    <p class="error-code">403</p>
    <h1 class="error-title">Access denied</h1>
    <p class="error-message">
        You do not have permission to view this page. Contact your administrator if you believe this is a mistake.
    </p>
    <div class="error-actions">
        <a href="javascript:history.back()" class="btn btn-secondary">Go back</a>
        <a href="{{ url('/') }}" class="btn btn-primary">Home</a>
    </div>
@endsection
