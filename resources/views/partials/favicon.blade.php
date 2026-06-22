@php
    $faviconUrl = \App\Models\Setting::resolveFaviconUrl($schoolLogo ?? null);
@endphp
@if($faviconUrl)
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" type="image/png" href="{{ $faviconUrl }}">
@endif
