@php
    $faviconUrl = !empty($useVidyasetuDefault)
        ? null
        : \App\Models\Setting::resolveFaviconUrl($schoolLogo ?? null);
    $defaultFaviconUrl = asset('images/vidyasetu-favicon.svg');
@endphp
@if($faviconUrl)
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" type="image/png" href="{{ $faviconUrl }}">
@else
    <link rel="icon" type="image/svg+xml" href="{{ $defaultFaviconUrl }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ $defaultFaviconUrl }}">
@endif
