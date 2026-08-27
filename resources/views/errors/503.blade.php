@extends('errors.layout')

@section('title', 'Maintenance')

@section('content')
    <p class="error-code">503</p>
    <h1 class="error-title">We&rsquo;ll be right back</h1>
    <p class="error-message">
        VidyaSetu is temporarily unavailable while we perform maintenance. Please check back shortly.
    </p>
    <div class="error-actions">
        <a href="javascript:location.reload()" class="btn btn-primary">Try again</a>
    </div>
@endsection
