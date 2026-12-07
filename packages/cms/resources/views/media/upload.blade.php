<form method="post" action="{{ route('admin.cms.media.store') }}" enctype="multipart/form-data"
      hx-post="{{ route('admin.cms.media.store') }}" hx-encoding="multipart/form-data"
      hx-target="#media-upload-feedback" hx-swap="innerHTML"
      data-media-upload-form>
    @csrf
    <input type="hidden" name="source" value="{{ $mode }}">
    <div data-media-drop tabindex="0" aria-label="上传区域，可拖拽或粘贴图片"
         class="flex min-h-36 flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-stone-300 bg-stone-50/70 p-3 text-center data-[dragging]:border-emerald-600 data-[dragging]:bg-emerald-50 dark:border-stone-700 dark:bg-stone-800/45 dark:data-[dragging]:bg-emerald-950/40">
        <i class="bi bi-cloud-arrow-up text-xl text-stone-500 dark:text-stone-400" aria-hidden="true"></i>
        <p class="text-xs font-medium">拖拽或粘贴图片</p>
        <input type="file" name="image" id="media-upload-input" accept="image/jpeg,image/png,image/webp"
               class="peer sr-only" aria-label="选择文件" required>
        <label for="media-upload-input" class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-stone-200 bg-white px-3 text-xs font-medium hover:bg-stone-100 peer-focus-visible:outline-2 peer-focus-visible:outline-emerald-600 dark:border-stone-700 dark:bg-stone-900 dark:hover:bg-stone-800">
            选择文件
        </label>
        <p class="text-[11px] text-stone-500 dark:text-stone-400">JPEG、PNG、WebP · 最大 {{ \Illuminate\Support\Number::fileSize(config('adminflow-cms.media.max_kilobytes') * 1024) }}</p>
    </div>
    <div id="media-upload-feedback" role="status" aria-live="polite" class="empty:hidden mt-2">
        @error('image')
            @include('adminflow-cms::media.upload-error')
        @enderror
    </div>
    <noscript><button type="submit" class="mt-2 rounded-lg border px-3 py-2 text-xs">上传</button></noscript>
</form>
