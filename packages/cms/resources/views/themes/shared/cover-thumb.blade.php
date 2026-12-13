@php
    $coverThumb = $post->coverThumbnailUrl();
    $isDefaultCover = $coverThumb === null;
@endphp
<img class="post-thumb {{ $class ?? '' }}"
     src="{{ $coverThumb ?? asset('images/default-cover-' . $theme . '.webp') }}"
     alt="{{ $isDefaultCover ? '' : $post->coverAlt() }}"
     loading="lazy"
     style="object-position: {{ $post->coverPosition() }}">
