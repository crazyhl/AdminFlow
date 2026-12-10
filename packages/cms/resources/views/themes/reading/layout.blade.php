<!doctype html>
<html lang="zh-CN" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $settings->seo_description ?? $settings->site_description }}">
    <title>@hasSection('title')@yield('title') · @endif{{ $settings->site_name }}</title>
    <link rel="alternate" type="application/rss+xml" title="{{ $settings->site_name }} RSS" href="{{ route('cms.feed') }}">
    @include('adminflow-cms::themes.shared.theme-script')
    @vite([
        'packages/cms/resources/css/frontend.css',
        'packages/cms/resources/css/theme-reading.css',
        'packages/cms/resources/js/frontend.js',
    ])
</head>
<body class="theme-reading">
<header class="header">
    <div class="shell">
        <a class="brand" href="{{ route('cms.home') }}">{{ $settings->site_name }}</a>
        @include('adminflow-cms::themes.reading.navigation')
    </div>
</header>
<main class="shell">
    @yield('content')
</main>
<footer>
    <div class="shell">
        <span>© {{ now()->year }} {{ $settings->site_name }}</span>
        <span>
            <a href="{{ route('cms.archive') }}">归档</a> ·
            <a href="{{ route('cms.feed') }}">RSS</a> ·
            <a href="{{ route('cms.sitemap') }}">站点地图</a>
        </span>
    </div>
</footer>
<div id="af-toast" class="af-toast" data-type="info" hidden></div>
</body>
</html>
