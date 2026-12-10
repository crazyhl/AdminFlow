<section id="comments-section" class="comments">
    <header class="comments-header">
        <h2 class="text-lg font-semibold text-stone-900 dark:text-stone-100">评论（{{ $roots->total() }}）</h2>
    </header>

    @if($canComment)
        <form
            method="POST"
            action="{{ route('cms.comments.store', $post->slug) }}"
            class="comment-form mt-4 space-y-3"
            hx-post="{{ route('cms.comments.store', $post->slug) }}"
            hx-target="#comments-section"
            hx-swap="outerHTML"
        >
            @csrf
            <div class="hidden" aria-hidden="true">
                <label>网站<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <label class="block">
                <span class="text-sm text-stone-700 dark:text-stone-300">昵称</span>
                <input type="text" name="nickname" value="{{ old('nickname') }}" required maxlength="40" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
            </label>
            @error('nickname')<p class="comment-error text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            <label class="block">
                <span class="text-sm text-stone-700 dark:text-stone-300">邮箱（不公开，可选）</span>
                <input type="email" name="email" value="{{ old('email') }}" maxlength="120" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">
            </label>
            @error('email')<p class="comment-error text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            <label class="block">
                <span class="text-sm text-stone-700 dark:text-stone-300">评论正文</span>
                <textarea name="body" rows="4" required maxlength="2000" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100">{{ old('body') }}</textarea>
            </label>
            @error('body')<p class="comment-error text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            @error('parent_id')<p class="comment-error text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            <button type="submit" class="inline-flex items-center rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white dark:bg-stone-100 dark:text-stone-900">提交评论</button>
        </form>
    @else
        <p class="comments-closed mt-4 text-sm text-stone-500 dark:text-stone-400">该内容已关闭评论。</p>
    @endif

    @if($roots->isEmpty())
        <p class="comments-empty mt-6 text-sm text-stone-500 dark:text-stone-400">暂无评论。</p>
    @else
        <ol class="comment-list mt-6 space-y-4">
            @foreach($tree as $node)
                @include('adminflow-cms::comments.node', ['node' => $node])
            @endforeach
        </ol>
        <div class="comment-pagination mt-6" hx-boost="true" hx-target="#comments-section" hx-swap="outerHTML">
            {{ $roots->links() }}
        </div>
    @endif
</section>
