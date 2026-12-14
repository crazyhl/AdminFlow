<img class="post-thumb {{ $class ?? '' }}"
     src="{{ $post->cover['thumbnail'] ?? asset('images/default-cover-' . $theme . '.webp') }}"
     alt="{{ $post->cover['thumbnail'] === null ? '' : $post->cover['alt'] }}"
     loading="lazy"
     style="object-position: {{ $post->cover['position'] }}">
