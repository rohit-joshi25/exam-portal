@extends('errors.layout')

@section('title', 'Too many requests')

@section('content')
    <p class="error-code">429</p>
    <h1 class="error-title">Too many requests</h1>
    <p class="error-message">
        You have made too many requests in a short time. Please wait a moment and try again.
    </p>
    <div class="error-actions">
        <a href="javascript:history.back()" class="btn btn-secondary">Go back</a>
        <a href="{{ url('/') }}" class="btn btn-primary">Home</a>
    </div>
@endsection
