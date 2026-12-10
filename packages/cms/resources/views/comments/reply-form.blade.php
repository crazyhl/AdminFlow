<form id="comment-reply-form-{{ $comment->id }}"
      method="POST"
      action="{{ route('admin.cms.comments.reply', $comment) }}"
      hx-post="{{ route('admin.cms.comments.reply', $comment) }}"
      hx-target="#comment-reply-form-{{ $comment->id }}"
      hx-swap="outerHTML"
      class="p-6 space-y-4">
    @csrf
    <p class="text-xs text-stone-500 dark:text-stone-400">
        回复「{{ \Illuminate\Support\Str::limit($comment->body, 50) }}」
    </p>
    <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1" for="comment-reply-body-{{ $comment->id }}">回复正文</label>
    <textarea id="comment-reply-body-{{ $comment->id }}" name="body" rows="4" required maxlength="2000"
              class="w-full rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919] px-3 py-2 text-xs text-stone-800 dark:text-stone-200 focus:outline-none focus:ring-1 focus:ring-stone-400">{{ old('body') }}</textarea>
    @error('body')
        <p class="text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
    @enderror
    <div class="flex items-center justify-end gap-2.5 pt-1">
        <button type="button" class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium" data-hs-overlay="#comment-reply-{{ $comment->id }}">取消</button>
        <button type="submit" class="inline-flex h-8 items-center px-3 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium">发布回复</button>
    </div>
</form>
