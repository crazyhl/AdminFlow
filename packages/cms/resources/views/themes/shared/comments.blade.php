<section id="comments-section" class="comments">
    <header class="comments-header">
        <h2>评论（{{ $roots->total() }}）</h2>
    </header>

    @if($canComment)
        <form
            method="POST"
            action="{{ route('cms.comments.store', $post->slug) }}"
            class="comment-form"
            hx-post="{{ route('cms.comments.store', $post->slug) }}"
            hx-target="#comments-section"
            hx-swap="outerHTML"
        >
            @csrf
            <div class="af-sr-only" aria-hidden="true">
                <label>网站<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <label>
                <span>昵称</span>
                <input type="text" name="nickname" value="{{ old('nickname') }}" required maxlength="40">
            </label>
            @error('nickname')<p class="comment-error">{{ $message }}</p>@enderror
            <label>
                <span>邮箱（不公开，可选）</span>
                <input type="email" name="email" value="{{ old('email') }}" maxlength="120">
            </label>
            @error('email')<p class="comment-error">{{ $message }}</p>@enderror
            <label>
                <span>评论正文</span>
                <textarea name="body" rows="4" required maxlength="2000">{{ old('body') }}</textarea>
            </label>
            @error('body')<p class="comment-error">{{ $message }}</p>@enderror
            @error('parent_id')<p class="comment-error">{{ $message }}</p>@enderror
            <button type="submit">提交评论</button>
        </form>
    @else
        <p class="comments-closed">该内容已关闭评论。</p>
    @endif

    @if($roots->isEmpty())
        <p class="comments-empty">暂无评论。</p>
    @else
        <ol class="comment-list">
            @foreach($tree as $node)
                @include('adminflow-cms::themes.shared.comment-node', ['node' => $node])
            @endforeach
        </ol>
        <div class="frontend-pagination" hx-boost="true" hx-target="#comments-section" hx-swap="outerHTML">
            {{ $roots->links('adminflow-cms::themes.shared.pagination') }}
        </div>
    @endif
</section>
