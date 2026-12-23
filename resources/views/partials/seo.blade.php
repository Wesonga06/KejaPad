@php
    $siteUrl = rtrim(config('app.url'), '/').'/';
    $title = 'KejaPad: Rental management for landlords in Kenya';
    $description = 'Track rent, utilities, repairs, deposits and move-outs in one place. KejaPad is built for landlords, tenants and caretakers in Kenya, with M-Pesa rent payments.';
    $image = $siteUrl.'og-image.png';
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $siteUrl.'#organization', 'name' => 'KejaPad', 'url' => $siteUrl, 'logo' => $siteUrl.'icon-512.png'],
            ['@type' => 'WebSite', '@id' => $siteUrl.'#website', 'name' => 'KejaPad', 'url' => $siteUrl, 'inLanguage' => 'en-KE', 'publisher' => ['@id' => $siteUrl.'#organization']],
            ['@type' => 'WebApplication', 'name' => 'KejaPad', 'url' => $siteUrl, 'description' => $description, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Any', 'areaServed' => ['@type' => 'Country', 'name' => 'Kenya'], 'publisher' => ['@id' => $siteUrl.'#organization']],
        ],
    ];
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="{{ $siteUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="KejaPad">
<meta property="og:locale" content="en_KE">
<meta property="og:url" content="{{ $siteUrl }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="KejaPad. Rent day, sorted.">
<meta name="twitter:card" content="summary_large_image">
@if(config('app.google_site_verification'))
<meta name="google-site-verification" content="{{ config('app.google_site_verification') }}">
@endif
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
