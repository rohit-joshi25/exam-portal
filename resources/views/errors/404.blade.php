@extends('errors.layout')

@section('title', 'Page not found')

@section('content')
    <p class="error-code">404</p>
    <h1 class="error-title">Page not found</h1>
    <p class="error-message">
        The page you are looking for does not exist or may have been moved.
    </p>
    <div class="error-actions">
        <a href="javascript:history.back()" class="btn btn-secondary">Go back</a>
        <a href="{{ url('/') }}" class="btn btn-primary">Home</a>
    </div>
@endsection
