@php($coverThumb = $post->coverThumbnailUrl())
@if($coverThumb)
    <img class="post-thumb {{ $class ?? '' }}"
         src="{{ $coverThumb }}"
         alt="{{ $post->coverAlt() }}"
         loading="lazy"
         style="object-position: {{ $post->coverPosition() }}">
@else
    <div class="post-thumb post-thumb-empty {{ $class ?? '' }}" aria-hidden="true">
        <span>{{ mb_substr($post->title, 0, 1) }}</span>
    </div>
@endif
