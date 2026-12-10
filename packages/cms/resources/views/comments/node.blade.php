@php($comment = $node['comment'])
<li class="comment-node comment-depth-{{ $node['display_depth'] }}" data-depth="{{ $node['depth'] }}">
    @if($comment->isDeleted())
        <p class="comment-deleted text-sm text-stone-400 italic dark:text-stone-500">该评论已删除</p>
    @else
        <div class="comment-meta flex flex-wrap items-center gap-2 text-sm">
            <strong class="font-medium text-stone-900 dark:text-stone-100">{{ $comment->displayName() }}</strong>
            @if($comment->isAdminReply())
                <span class="comment-admin-badge rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">博主</span>
            @endif
            <time class="text-stone-400 dark:text-stone-500">{{ $comment->created_at?->format('Y-m-d H:i') }}</time>
            @if($node['reply_to'])
                <span class="comment-reply-to text-stone-500 dark:text-stone-400">回复 {{ '@' . $node['reply_to'] }}</span>
            @endif
        </div>
        <div class="comment-body mt-2 whitespace-pre-line text-stone-700 dark:text-stone-300">{{ $comment->body }}</div>
    @endif

    @if($canComment && $comment->status === \AdminFlow\CMS\Enums\CommentStatus::APPROVED)
        <details class="comment-reply-form mt-2">
            <summary class="cursor-pointer text-sm text-stone-500 dark:text-stone-400">回复</summary>
            <form
                method="POST"
                action="{{ route('cms.comments.store', $post->slug) }}"
                class="mt-2 space-y-2"
                hx-post="{{ route('cms.comments.store', $post->slug) }}"
                hx-target="#comments-section"
                hx-swap="outerHTML"
            >
                @csrf
                <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                <div class="hidden" aria-hidden="true">
                    <label>网站<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                <label class="block">
                    <span class="text-sm text-stone-700 dark:text-stone-300">昵称</span>
                    <input type="text" name="nickname" value="{{ old('nickname') }}" required maxlength="40" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                </label>
                <label class="block">
                    <span class="text-sm text-stone-700 dark:text-stone-300">邮箱（不公开，可选）</span>
                    <input type="email" name="email" value="{{ old('email') }}" maxlength="120" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
                </label>
                <label class="block">
                    <span class="text-sm text-stone-700 dark:text-stone-300">回复正文</span>
                    <textarea name="body" rows="3" required maxlength="2000" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">{{ old('body') }}</textarea>
                </label>
                @error('body')<p class="comment-error text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                <button type="submit" class="inline-flex items-center rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white dark:bg-stone-100 dark:text-stone-900">提交回复</button>
            </form>
        </details>
    @endif

    @if($node['children'] !== [])
        <ol class="comment-children mt-4 space-y-4 border-l border-stone-200 pl-4 dark:border-stone-800">
            @foreach($node['children'] as $child)
                @include('adminflow-cms::comments.node', ['node' => $child])
            @endforeach
        </ol>
    @endif
</li>
