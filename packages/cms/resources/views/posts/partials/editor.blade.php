<!-- Nordic 原生轻量双栏 Markdown 编辑器 -->
<div id="editor-wrapper"
     data-post-editor
     data-preview-url="{{ route('admin.cms.posts.preview-render') }}"
     class="rounded-2xl bg-white dark:bg-[#202020] border border-stone-200/70 dark:border-stone-800 flex flex-col shadow-2xs overflow-hidden transition-all duration-200">
    <!-- 编辑器工具栏 -->
    <div class="h-11 px-4 border-b border-stone-200/70 dark:border-stone-800 flex items-center justify-between bg-stone-50/70 dark:bg-[#222222] select-none text-xs">
        <!-- 快捷格式化按钮组 -->
        <div class="flex items-center gap-1 text-stone-600 dark:text-stone-400">
            <button type="button" data-action="insert" data-prefix="**" data-suffix="**" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="加粗 (Ctrl+B)">
                <i class="bi bi-type-bold"></i>
            </button>
            <button type="button" data-action="insert" data-prefix="*" data-suffix="*" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="斜体 (Ctrl+I)">
                <i class="bi bi-type-italic"></i>
            </button>
            <button type="button" data-action="insert" data-prefix="## " data-suffix="" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="二级标题">
                <i class="bi bi-type-h2"></i>
            </button>
            <button type="button" data-action="insert" data-prefix="### " data-suffix="" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="三级标题">
                <i class="bi bi-type-h3"></i>
            </button>
            <div class="h-4 w-px bg-stone-200 dark:bg-stone-700 mx-1"></div>
            <button type="button" data-action="insert" data-prefix="> " data-suffix="" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="引用块">
                <i class="bi bi-quote"></i>
            </button>
            <button type="button" data-action="insert" data-prefix="`" data-suffix="`" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="行内代码">
                <i class="bi bi-code"></i>
            </button>
            <button type="button" data-action="insert" data-prefix="```&#10;" data-suffix="&#10;```" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="围栏代码块">
                <i class="bi bi-code-square"></i>
            </button>
            <button type="button" data-action="insert" data-prefix="[链接描述](" data-suffix=")" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="超链接">
                <i class="bi bi-link-45deg"></i>
            </button>
            @can('cms.media.view')
                <button type="button" data-open-media-picker data-hs-overlay="#post-media-picker"
                        hx-get="{{ route('admin.cms.media.picker') }}" hx-target="#post-media-picker-content" hx-swap="innerHTML"
                        class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="从媒体库插入图片" aria-label="从媒体库插入图片">
                    <i class="bi bi-images" aria-hidden="true"></i>
                </button>
            @endcan
            <button type="button" data-action="insert" data-prefix="![图片描述](" data-suffix=")" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="插入图片">
                <i class="bi bi-image"></i>
            </button>
            <button type="button" data-action="table" class="p-1.5 rounded hover:bg-stone-200/60 dark:hover:bg-stone-700" title="插入 Markdown 表格">
                <i class="bi bi-table"></i>
            </button>
        </div>

        <!-- 模式切换与字数统计 -->
        <div class="flex items-center gap-3">
            <span id="word-count" class="text-[11px] font-mono text-stone-400">0 字</span>

            <!-- 模式切换胶囊 -->
            <div class="inline-flex items-center p-0.5 rounded-lg bg-stone-200/60 dark:bg-stone-800 text-[11px]">
                <button type="button" data-action="mode" data-mode="split" id="btn-mode-split" class="px-2 py-0.5 rounded-md font-medium bg-white dark:bg-[#191919] text-stone-900 dark:text-stone-100 shadow-2xs" title="双栏对照">
                    <i class="bi bi-layout-split"></i>
                </button>
                <button type="button" data-action="mode" data-mode="edit" id="btn-mode-edit" class="px-2 py-0.5 rounded-md font-medium text-stone-500 hover:text-stone-900 dark:hover:text-stone-100" title="纯写作">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" data-action="mode" data-mode="preview" id="btn-mode-preview" class="px-2 py-0.5 rounded-md font-medium text-stone-500 hover:text-stone-900 dark:hover:text-stone-100" title="纯排版预览">
                    <i class="bi bi-eye"></i>
                </button>
            </div>

            <!-- 全屏沉浸写作按钮 -->
            <button type="button" data-action="fullscreen" class="p-1.5 rounded text-stone-400 hover:text-stone-700 dark:hover:text-stone-200" title="全屏沉浸模式 (F11)">
                <i class="bi bi-arrows-fullscreen text-xs"></i>
            </button>
        </div>
    </div>

    <!-- 主编辑分栏工作区 -->
    <div id="editor-grid" data-editor-mode="split" class="grid grid-cols-1 lg:grid-cols-2 grid-rows-2 lg:grid-rows-1 divide-y lg:divide-y-0 lg:divide-x divide-stone-200/70 dark:divide-stone-800 flex-1 min-h-0">
        <!-- 左栏：Markdown 源码输入区 -->
        <div id="editor-pane-left" class="relative flex flex-1 flex-col min-h-0 min-w-0 overflow-hidden p-4 bg-transparent">
            <textarea name="body_markdown" id="markdown-textarea" rows="25" placeholder="{{ Gate::allows('cms.media.upload') ? '输入 Markdown，可拖拽或粘贴图片上传' : '在此输入 Markdown 原文' }}" required class="w-full flex-1 min-h-0 p-2 font-mono text-xs leading-relaxed text-stone-800 dark:text-stone-200 bg-transparent border-0 focus:ring-0 focus:outline-none resize-none select-text">{{ old('body_markdown', $post->body_markdown) }}</textarea>

            @can('cms.media.upload')
                <div id="drop-overlay" class="absolute inset-0 bg-stone-100/90 dark:bg-stone-900/90 border-2 border-dashed border-stone-400 dark:border-stone-600 rounded-xl flex flex-col items-center justify-center pointer-events-none hidden z-20">
                    <i class="bi bi-cloud-arrow-up text-3xl text-stone-500 mb-2" aria-hidden="true"></i>
                    <span class="text-xs font-medium text-stone-700 dark:text-stone-300">松开上传并插入图片</span>
                </div>
            @endcan
            <p data-editor-media-status role="status" aria-live="polite" class="empty:hidden mt-2 text-xs text-stone-600 dark:text-stone-300"></p>
        </div>

        <!-- 右栏：实时排版渲染区 -->
        <div id="editor-pane-right" class="relative flex flex-1 flex-col min-h-0 min-w-0 overflow-y-auto p-6 bg-stone-50/30 dark:bg-[#1c1c1c]/40">
            <div id="markdown-preview" class="prose prose-stone dark:prose-invert max-w-none w-full text-stone-800 dark:text-stone-200">
                <!-- 实时渲染注入点 -->
            </div>
        </div>
    </div>
</div>
