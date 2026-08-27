@extends('errors.layout')

@section('title', 'Something went wrong')

@section('content')
    <p class="error-code">500</p>
    <h1 class="error-title">Something went wrong</h1>
    <p class="error-message">
        We hit an unexpected problem while loading this page. Our team has been notified.
        Please try again in a few minutes.
    </p>
    <div class="error-actions">
        <a href="javascript:history.back()" class="btn btn-secondary">Go back</a>
        <a href="{{ url('/') }}" class="btn btn-primary">Home</a>
    </div>
@endsection
