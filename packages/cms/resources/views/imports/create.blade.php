@extends('adminflow-core::layouts.admin')

@section('title', '新建 Hugo 导入')
@section('breadcrumb', 'Hugo 导入 / 新建')

@section('content')
    @php
        $sourceType = old('source_type', \AdminFlow\CMS\Models\ImportBatch::SOURCE_UPLOAD);
        $uploadMaxLabel = round($uploadMaxKb / 1024, 1) . ' MB';
        $sources = [
            \AdminFlow\CMS\Models\ImportBatch::SOURCE_UPLOAD => [
                'label' => '上传 ZIP',
                'description' => '上传 Hugo 项目压缩包，后台安全解压到私有临时目录后预检。',
                'icon' => 'bi-file-earmark-zip',
            ],
            \AdminFlow\CMS\Models\ImportBatch::SOURCE_PATH => [
                'label' => '服务器目录',
                'description' => '填写 PHP 运行环境可读的已有 Hugo 目录绝对路径。',
                'icon' => 'bi-folder2-open',
            ],
        ];
    @endphp

    <div class="w-full max-w-3xl space-y-6">
        <x-admin::page-header title="新建 Hugo 导入" description="点击开始预检后上传来源并执行只读预检；确认前不会写入文章、分类、标签或媒体。">
            <x-slot:actions>
                <a href="{{ route('admin.cms.imports.index') }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-stone-200 px-3 text-xs font-medium text-stone-700 hover:bg-stone-50 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>返回批次列表</span>
                </a>
            </x-slot:actions>
        </x-admin::page-header>

        <div class="flex items-center gap-3 text-xs" aria-label="导入步骤">
            <div class="flex items-center gap-2 font-semibold text-stone-900 dark:text-stone-100">
                <span class="grid size-6 place-items-center rounded-full bg-stone-900 font-mono text-[11px] text-white dark:bg-stone-100 dark:text-stone-900">1</span>
                <span>选择来源</span>
            </div>
            <span class="h-px flex-1 bg-stone-200 dark:bg-stone-800" aria-hidden="true"></span>
            <div class="flex items-center gap-2 text-stone-400 dark:text-stone-500">
                <span class="grid size-6 place-items-center rounded-full border border-stone-300 font-mono text-[11px] dark:border-stone-700">2</span>
                <span>预检与确认</span>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.cms.imports.preflight') }}" enctype="multipart/form-data"
              data-import-form data-max-bytes="{{ $uploadMaxKb * 1024 }}" class="space-y-5">
            @csrf

            @if($errors->any())
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                    <div class="flex items-center gap-1.5 font-medium">
                        <i class="bi bi-x-circle-fill text-rose-600" aria-hidden="true"></i>
                        <span>请检查以下问题：</span>
                    </div>
                    <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-stone-600 dark:text-stone-400">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded-xl border border-stone-200/70 bg-white dark:border-stone-800 dark:bg-[#202020]">
                <div class="space-y-5 p-5">
                    <fieldset>
                        <legend class="mb-2 block text-xs font-semibold text-stone-900 dark:text-stone-100">导入来源</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach($sources as $value => $source)
                                <label class="cursor-pointer">
                                    <input type="radio" name="source_type" value="{{ $value }}"
                                           @checked($sourceType === $value)
                                           class="peer sr-only" data-source-option>
                                    <span class="flex h-full flex-col gap-1.5 rounded-xl border border-stone-200 bg-white p-3.5 transition-colors peer-checked:border-stone-900 peer-checked:bg-stone-50 peer-focus-visible:ring-2 peer-focus-visible:ring-stone-400 dark:border-stone-700 dark:bg-[#191919] dark:peer-checked:border-stone-100 dark:peer-checked:bg-stone-800/40">
                                        <span class="flex items-center gap-2 text-xs font-semibold text-stone-900 dark:text-stone-100">
                                            <i class="bi {{ $source['icon'] }} text-sm text-stone-500 dark:text-stone-400" aria-hidden="true"></i>
                                            <span>{{ $source['label'] }}</span>
                                        </span>
                                        <span class="text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">{{ $source['description'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('source_type')
                            <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div data-source-pane="upload" @if($sourceType !== \AdminFlow\CMS\Models\ImportBatch::SOURCE_UPLOAD) hidden @endif>
                        <label for="import-archive" class="mb-1 block text-xs font-semibold text-stone-900 dark:text-stone-100">Hugo ZIP 压缩包</label>
                        <div class="flex flex-col gap-3 rounded-xl border border-dashed border-stone-300 bg-stone-50/70 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-stone-700 dark:bg-stone-800/30">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-stone-200 bg-white text-stone-500 dark:border-stone-700 dark:bg-[#202020] dark:text-stone-400">
                                    <i class="bi bi-file-earmark-zip text-base" aria-hidden="true"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="truncate text-xs font-medium text-stone-900 dark:text-stone-100" data-archive-name>未选择文件</div>
                                    <div class="mt-0.5 text-[11px] text-stone-500 dark:text-stone-400">最大 {{ $uploadMaxLabel }} · 点击开始预检后上传</div>
                                </div>
                            </div>
                            <input type="file" name="archive" id="import-archive" accept=".zip,application/zip"
                                   class="peer sr-only" data-archive-input>
                            <label for="import-archive"
                                   class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-stone-200 bg-white px-3 text-xs font-medium text-stone-700 hover:bg-stone-100 peer-focus-visible:outline-2 peer-focus-visible:outline-stone-400 dark:border-stone-700 dark:bg-[#191919] dark:text-stone-300 dark:hover:bg-stone-800">
                                选择 ZIP 文件
                            </label>
                        </div>
                        <p class="mt-1.5 text-[11px] text-stone-500 dark:text-stone-400">支持直接包含 content/ 或单层项目目录的 ZIP；上传后只解压到私有临时目录。</p>
                        @error('archive')
                            <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-source-pane="path" @if($sourceType !== \AdminFlow\CMS\Models\ImportBatch::SOURCE_PATH) hidden @endif>
                        <label for="source_path" class="mb-1 block text-xs font-semibold text-stone-900 dark:text-stone-100">服务器目录</label>
                        <input type="text" name="source_path" id="source_path" maxlength="500"
                               value="{{ old('source_path', $defaultPath) }}" placeholder="/var/www/hugo-blog"
                               autocomplete="off" spellcheck="false" data-source-path
                               class="h-11 w-full rounded-lg border border-stone-200 bg-white px-3 font-mono text-xs text-stone-800 placeholder-stone-400 focus:outline-none focus:ring-1 focus:ring-stone-400 dark:border-stone-700 dark:bg-[#191919] dark:text-stone-200">
                        <p class="mt-1.5 text-[11px] text-stone-500 dark:text-stone-400">填写 PHP 运行环境可读的绝对路径，目录下需包含 content/。源目录保持只读，不会修改或删除原始文件。</p>
                        @error('source_path')
                            <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div data-progress-panel hidden class="space-y-3 border-t border-stone-200 px-5 py-4 dark:border-stone-800">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-xs font-semibold text-stone-900 dark:text-stone-100">处理进度</h2>
                        <span data-progress-summary class="text-[11px] text-stone-500 dark:text-stone-400">准备开始</span>
                    </div>
                    <div data-progress-stage="upload" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-[11px]">
                            <span class="font-medium text-stone-700 dark:text-stone-300">1. 上传 ZIP</span>
                            <span data-stage-text class="text-stone-500 dark:text-stone-400">等待</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-stone-200 dark:bg-stone-800">
                            <div data-stage-bar class="h-full w-0 rounded-full bg-stone-900 transition-[width] duration-150 dark:bg-stone-100"></div>
                        </div>
                    </div>
                    <div data-progress-stage="extract" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-[11px]">
                            <span class="font-medium text-stone-700 dark:text-stone-300">2. 解压压缩包</span>
                            <span data-stage-text class="text-stone-500 dark:text-stone-400">等待</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-stone-200 dark:bg-stone-800">
                            <div data-stage-bar class="h-full w-0 rounded-full bg-stone-900 transition-[width] duration-150 dark:bg-stone-100"></div>
                        </div>
                    </div>
                    <div data-progress-stage="preflight" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-[11px]">
                            <span class="font-medium text-stone-700 dark:text-stone-300">3. 预检内容</span>
                            <span data-stage-text class="text-stone-500 dark:text-stone-400">等待</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-stone-200 dark:bg-stone-800">
                            <div data-stage-bar class="h-full w-0 rounded-full bg-stone-900 transition-[width] duration-150 dark:bg-stone-100"></div>
                        </div>
                    </div>
                    <p data-progress-error role="alert" hidden class="text-xs text-rose-700 dark:text-rose-300"></p>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-stone-200 bg-stone-50/60 px-5 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-stone-800 dark:bg-[#1d1c1b]">
                    <p class="text-[11px] text-stone-500 dark:text-stone-400">预检不会写入业务数据；导入时以当前超级管理员作为作者。</p>
                    <button type="submit" data-preflight-submit @disabled($sourceType === \AdminFlow\CMS\Models\ImportBatch::SOURCE_UPLOAD)
                            class="inline-flex h-8 items-center justify-center gap-1.5 rounded-lg bg-stone-900 px-3.5 text-xs font-medium text-white transition-colors hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-stone-200">
                        <span>开始预检</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.querySelector('[data-import-form]');
            if (!form) return;
            const options = form.querySelectorAll('[data-source-option]');
            const panes = form.querySelectorAll('[data-source-pane]');
            const archiveInput = form.querySelector('[data-archive-input]');
            const archiveName = form.querySelector('[data-archive-name]');
            const pathInput = form.querySelector('[data-source-path]');
            const submit = form.querySelector('[data-preflight-submit]');
            const panel = form.querySelector('[data-progress-panel]');
            const summary = form.querySelector('[data-progress-summary]');
            const errorBox = form.querySelector('[data-progress-error]');
            const stages = {
                upload: form.querySelector('[data-progress-stage="upload"]'),
                extract: form.querySelector('[data-progress-stage="extract"]'),
                preflight: form.querySelector('[data-progress-stage="preflight"]'),
            };
            const maxBytes = Number(form.dataset.maxBytes || 0);
            let processing = false;
            let xhr = null;

            const currentSource = function () {
                const active = form.querySelector('[data-source-option]:checked');
                return active ? active.value : 'upload';
            };
            const setStage = function (name, percent, text, done) {
                const stage = stages[name];
                if (!stage) return;
                const bar = stage.querySelector('[data-stage-bar]');
                const label = stage.querySelector('[data-stage-text]');
                const value = percent === null ? 0 : Math.max(0, Math.min(100, percent));
                bar.style.width = value + '%';
                label.textContent = text;
                bar.classList.toggle('bg-emerald-600', Boolean(done));
                bar.classList.toggle('dark:bg-emerald-500', Boolean(done));
                bar.classList.toggle('bg-stone-900', !done);
                bar.classList.toggle('dark:bg-stone-100', !done);
            };
            const showError = function (message) {
                errorBox.textContent = message || '';
                errorBox.hidden = !message;
            };
            const updateSubmitState = function () {
                if (processing) {
                    submit.disabled = true;
                    return;
                }
                if (currentSource() === 'upload') {
                    submit.disabled = !(archiveInput && archiveInput.files && archiveInput.files[0]);
                    return;
                }
                submit.disabled = !pathInput || pathInput.value.trim() === '';
            };
            const togglePanes = function () {
                const source = currentSource();
                panes.forEach(function (pane) {
                    pane.hidden = pane.dataset.sourcePane !== source;
                });
                if (source !== 'upload' && panel && !processing) {
                    panel.hidden = true;
                }
                updateSubmitState();
            };
            const resetProgress = function (source) {
                panel.hidden = false;
                showError('');
                summary.textContent = source === 'upload' ? '等待上传' : '等待预检';
                stages.upload.hidden = source !== 'upload';
                stages.extract.hidden = source !== 'upload';
                setStage('upload', 0, '等待', false);
                setStage('extract', 0, '等待', false);
                setStage('preflight', 0, '等待', false);
            };
            const fail = function (message) {
                processing = false;
                if (xhr) {
                    xhr = null;
                }
                submit.textContent = '开始预检';
                updateSubmitState();
                showError(message || '预检失败，请稍后重试。');
                summary.textContent = '处理失败';
            };
            const handleEvent = function (event) {
                if (!event || !event.stage) return;
                if (event.stage === 'extract') {
                    setStage('upload', 100, '上传完成', true);
                    if (!event.total) {
                        summary.textContent = '正在解压压缩包…';
                        setStage('extract', null, '正在读取压缩包…', false);
                        return;
                    }
                    const percent = event.percent !== undefined ? event.percent : Math.round((event.done / event.total) * 100);
                    const done = event.done >= event.total;
                    setStage('extract', percent, done ? '解压完成 ' + event.total + ' 项' : '解压中 ' + event.done + ' / ' + event.total, done);
                    summary.textContent = done ? '解压完成，准备预检' : '正在解压压缩包…';
                    return;
                }
                if (event.stage === 'preflight') {
                    if (currentSource() === 'upload') {
                        setStage('upload', 100, '上传完成', true);
                        setStage('extract', 100, '解压完成', true);
                    }
                    if (!event.total) {
                        summary.textContent = '正在扫描 Hugo 内容…';
                        setStage('preflight', null, '正在扫描内容…', false);
                        return;
                    }
                    const percent = event.percent !== undefined ? event.percent : Math.round((event.done / event.total) * 100);
                    const done = event.done >= event.total;
                    setStage('preflight', percent, done ? '预检完成 ' + event.total + ' 项' : '预检中 ' + event.done + ' / ' + event.total, done);
                    summary.textContent = done ? '预检完成，正在整理结果…' : '正在预检内容…';
                    return;
                }
                if (event.stage === 'done') {
                    setStage('upload', 100, '上传完成', true);
                    setStage('extract', 100, '解压完成', true);
                    setStage('preflight', 100, '预检完成', true);
                    summary.textContent = '预检完成，正在跳转…';
                    if (event.redirect) {
                        window.location.assign(event.redirect);
                    }
                    return;
                }
                if (event.stage === 'error') {
                    fail(event.message);
                    return;
                }
            };
            const parseResponse = function (state, final) {
                const text = xhr.responseText || '';
                const chunk = text.slice(state.offset);
                state.offset = text.length;
                state.buffer += chunk;
                let index;
                while ((index = state.buffer.indexOf('\n')) !== -1) {
                    const line = state.buffer.slice(0, index).trim();
                    state.buffer = state.buffer.slice(index + 1);
                    if (!line) continue;
                    try {
                        handleEvent(JSON.parse(line));
                    } catch (error) {
                        // Ignore non-NDJSON lines; validation errors are handled on load.
                    }
                }
                if (final && state.buffer.trim() !== '') {
                    try {
                        handleEvent(JSON.parse(state.buffer.trim()));
                    } catch (error) {
                        // Ignore non-NDJSON payload.
                    }
                    state.buffer = '';
                }
            };
            options.forEach(function (option) {
                option.addEventListener('change', togglePanes);
            });
            if (pathInput) {
                pathInput.addEventListener('input', updateSubmitState);
            }
            if (archiveInput) {
                archiveInput.addEventListener('change', function () {
                    const file = archiveInput.files && archiveInput.files[0];
                    archiveName.textContent = file ? file.name : '未选择文件';
                    if (panel && !processing) {
                        panel.hidden = true;
                    }
                    updateSubmitState();
                });
            }
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (processing || submit.disabled) return;
                const source = currentSource();
                if (source === 'upload') {
                    const file = archiveInput.files && archiveInput.files[0];
                    if (!file) {
                        showError('请先选择 ZIP 压缩包。');
                        return;
                    }
                    if (!file.name.toLowerCase().endsWith('.zip')) {
                        showError('仅支持 ZIP 格式的压缩包。');
                        return;
                    }
                    if (maxBytes > 0 && file.size > maxBytes) {
                        showError('ZIP 压缩包超过大小限制。');
                        return;
                    }
                } else if (!pathInput || pathInput.value.trim() === '') {
                    showError('请输入服务器上的 Hugo 源目录。');
                    return;
                }

                processing = true;
                submit.disabled = true;
                submit.textContent = '处理中…';
                resetProgress(source);

                const request = new XMLHttpRequest();
                xhr = request;
                const state = {offset: 0, buffer: ''};
                request.open('POST', form.action, true);
                request.setRequestHeader('Accept', 'application/json');
                request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                request.setRequestHeader('X-Import-Progress', '1');
                if (source === 'upload') {
                    setStage('upload', 0, '准备上传…', false);
                    request.upload.onprogress = function (uploadEvent) {
                        if (!uploadEvent.lengthComputable) return;
                        const value = Math.round((uploadEvent.loaded / uploadEvent.total) * 100);
                        setStage('upload', value, value >= 100 ? '上传完成，等待解压…' : '上传中 ' + value + '%', value >= 100);
                        summary.textContent = value >= 100 ? '上传完成，等待服务器处理…' : '正在上传 ZIP 压缩包…';
                    };
                    request.upload.onload = function () {
                        setStage('upload', 100, '上传完成，等待解压…', true);
                        summary.textContent = '上传完成，等待服务器处理…';
                    };
                } else {
                    summary.textContent = '正在准备预检…';
                    setStage('preflight', null, '正在准备…', false);
                }
                request.onprogress = function () {
                    parseResponse(state, false);
                };
                request.onload = function () {
                    parseResponse(state, true);
                    if (request.status >= 200 && request.status < 300) {
                        if (summary.textContent === '预检完成，正在跳转…' || !errorBox.hidden) return;
                        fail('预检响应异常，请稍后重试。');
                        return;
                    }
                    let message = '预检失败，请稍后重试。';
                    try {
                        const data = JSON.parse(request.responseText);
                        if (data && data.errors) {
                            const first = Object.values(data.errors)[0];
                            if (Array.isArray(first) && first.length > 0) message = first[0];
                        } else if (data && data.message) {
                            message = data.message;
                        }
                    } catch (error) {
                        if (request.status === 413) message = '压缩包超过服务器上传大小限制。';
                    }
                    fail(message);
                };
                request.onerror = function () {
                    fail('网络异常，预检请求失败，请重试。');
                };
                const body = new FormData(form);
                request.send(body);
            });
            togglePanes();
        })();
    </script>
@endpush
