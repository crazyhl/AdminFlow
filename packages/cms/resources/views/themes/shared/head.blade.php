<title>{{ $seo->title }}</title>
@if($seo->description)<meta name="description" content="{{ $seo->description }}">@endif
@if($seo->robots)<meta name="robots" content="{{ $seo->robots }}">@endif
@if($seo->canonical)<link rel="canonical" href="{{ $seo->canonical }}">@endif
<link rel="alternate" type="application/rss+xml" title="{{ $settings->site_name }} RSS" href="{{ route('cms.feed') }}">
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:site_name" content="{{ $settings->site_name }}">
<meta property="og:title" content="{{ $seo->title }}">
@if($seo->description)<meta property="og:description" content="{{ $seo->description }}">@endif
@if($seo->canonical)<meta property="og:url" content="{{ $seo->canonical }}">@endif
@if($seo->imageUrl)
<meta property="og:image" content="{{ $seo->imageUrl }}">
<meta property="og:image:alt" content="{{ $seo->imageAlt }}">
<meta name="twitter:image" content="{{ $seo->imageUrl }}">
@endif
<meta name="twitter:card" content="{{ $seo->imageUrl ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seo->title }}">
@if($seo->description)<meta name="twitter:description" content="{{ $seo->description }}">@endif
@foreach($seo->schemas as $schema)<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>@endforeach
