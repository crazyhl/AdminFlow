@php($comment = $node['comment'])
<li class="comment-node comment-depth-{{ $node['display_depth'] }}" data-depth="{{ $node['depth'] }}">
    @if($comment->isDeleted())
        <p class="comment-deleted">该评论已删除</p>
    @else
        <div class="comment-meta">
            <strong>{{ $comment->displayName() }}</strong>
            @if($comment->isAdminReply())
                <span class="comment-admin-badge">博主</span>
            @endif
            <time>{{ $comment->created_at?->format('Y-m-d H:i') }}</time>
            @if($node['reply_to'])
                <span>回复 {{ '@' . $node['reply_to'] }}</span>
            @endif
        </div>
        <div class="comment-body">{{ $comment->body }}</div>
    @endif

    @if($canComment && $comment->status === \AdminFlow\CMS\Enums\CommentStatus::APPROVED)
        <details class="comment-reply-form">
            <summary>回复</summary>
            <form
                method="POST"
                action="{{ route('cms.comments.store', $post->slug) }}"
                hx-post="{{ route('cms.comments.store', $post->slug) }}"
                hx-target="#comments-section"
                hx-swap="outerHTML"
            >
                @csrf
                <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                <div class="af-sr-only" aria-hidden="true">
                    <label>网站<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                <label>
                    <span>昵称</span>
                    <input type="text" name="nickname" value="{{ old('nickname') }}" required maxlength="40">
                </label>
                <label>
                    <span>邮箱（不公开，可选）</span>
                    <input type="email" name="email" value="{{ old('email') }}" maxlength="120">
                </label>
                <label>
                    <span>回复正文</span>
                    <textarea name="body" rows="3" required maxlength="2000">{{ old('body') }}</textarea>
                </label>
                @error('body')<p class="comment-error">{{ $message }}</p>@enderror
                <button type="submit">提交回复</button>
            </form>
        </details>
    @endif

    @if($node['children'] !== [])
        <ol class="comment-children">
            @foreach($node['children'] as $child)
                @include('adminflow-cms::themes.shared.comment-node', ['node' => $child])
            @endforeach
        </ol>
    @endif
</li>
