<footer>
    <div class="shell">
        <span>© {{ now()->year }} {{ $settings->site_name }}</span>
        <span>
            <a href="{{ route('cms.archive') }}">归档</a> ·
            <a href="{{ route('cms.feed') }}">RSS</a> ·
            <a href="{{ route('cms.sitemap') }}">站点地图</a>
            @if(filled($icpNumber))
                · <a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer">{{ $icpNumber }}</a>
            @endif
        </span>
    </div>
</footer>
