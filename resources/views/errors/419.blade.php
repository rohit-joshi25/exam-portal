@extends('errors.layout')

@section('title', 'Session expired')

@section('content')
    <p class="error-code">419</p>
    <h1 class="error-title">Session expired</h1>
    <p class="error-message">
        Your session has timed out for security. Please refresh the page and sign in again.
    </p>
    <div class="error-actions">
        <a href="javascript:location.reload()" class="btn btn-primary">Refresh page</a>
    </div>
@endsection
