@foreach($tree as $child)
    @include('adminflow-cms::themes.shared.comment-node', ['node' => $child])
@endforeach
@if($next)
    <li class="frontend-pagination">
        <a class="page-direction" href="{{ $next }}" hx-get="{{ $next }}" hx-target="closest li" hx-swap="outerHTML">查看更多回复</a>
    </li>
@endif
