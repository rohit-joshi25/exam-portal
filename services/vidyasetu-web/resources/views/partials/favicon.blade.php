@php
    $defaultFaviconUrl = asset('images/vidyasetu-favicon.svg');
    $faviconUrl = null;

    if (empty($useVidyasetuDefault)) {
        $logo = $schoolLogo ?? null;
        if (is_string($logo) && $logo !== '') {
            $faviconUrl = public_storage_url($logo);
        }
    }
@endphp
@if($faviconUrl)
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" type="image/png" href="{{ $faviconUrl }}">
@else
    <link rel="icon" type="image/svg+xml" href="{{ $defaultFaviconUrl }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ $defaultFaviconUrl }}">
@endif
