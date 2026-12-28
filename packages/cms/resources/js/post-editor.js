/**
 * AdminFlow CMS Markdown 编辑器独立的 Vite 驱动模块
 * 按容器 ([data-post-editor]) 挂载，快捷键绑定当前表单，避免向 window 重复注册
 */
import { highlightAllCodeBlocks } from './highlight.js';
import { uploadEditorImage } from './media.js';
import { HistoryManager } from './editor-history.js';
import { bindToolbar } from './editor-toolbar.js';
import { bindEditorShortcuts } from './editor-shortcuts.js';

export function initPostEditor(wrapper) {
    if (!wrapper || wrapper.__postEditorInitialized) return;
    wrapper.__postEditorInitialized = true;

    const textarea = wrapper.querySelector('#markdown-textarea');
    if (!textarea) return;

    const preview = wrapper.querySelector('#markdown-preview');
    const wordCount = wrapper.querySelector('#word-count');
    const editorGrid = wrapper.querySelector('#editor-grid');
    const editorPaneLeft = wrapper.querySelector('#editor-pane-left');
    const editorPaneRight = wrapper.querySelector('#editor-pane-right');
    const dropOverlay = wrapper.querySelector('#drop-overlay');
    const form = wrapper.closest('form') || document.getElementById('post-form');
    const previewUrl = wrapper.dataset.previewUrl;

    const historyManager = new HistoryManager(textarea);

    const scrollState = {
        expectedTarget: null,
        pendingSource: null,
        frame: null,
    };

    function scrollMax(element) {
        return Math.max(0, element.scrollHeight - element.clientHeight);
    }

    function isScrollableVisible(element) {
        return Boolean(element) && element.clientHeight > 0 && element.offsetParent !== null;
    }

    function setScrollTop(element, top) {
        if (!element) return;
        const next = Math.min(scrollMax(element), Math.max(0, top));
        if (Math.abs(element.scrollTop - next) < 1) return;
        element.scrollTop = next;
        scrollState.expectedTarget = { element, top: element.scrollTop };
    }

    function captureScrollRatio(element) {
        if (!element) return 0;
        const max = scrollMax(element);

        return max > 0 ? element.scrollTop / max : 0;
    }

    function restoreScrollRatio(element, ratio) {
        if (!element) return;
        const max = scrollMax(element);
        if (max <= 0) return;
        setScrollTop(element, Math.min(1, Math.max(0, ratio)) * max);
    }

    function syncScrollFrom(source) {
        if (!editorPaneRight || !source) return;
        const target = source === textarea ? editorPaneRight : textarea;
        if (!isScrollableVisible(source) || !isScrollableVisible(target)) return;
        const sourceMax = scrollMax(source);
        const targetMax = scrollMax(target);
        if (sourceMax <= 0 || targetMax <= 0) return;
        const ratio = Math.min(1, Math.max(0, source.scrollTop / sourceMax));
        setScrollTop(target, ratio * targetMax);
    }

    function handleScroll(element) {
        const expected = scrollState.expectedTarget;
        if (expected && expected.element === element && Math.abs(element.scrollTop - expected.top) < 1) {
            scrollState.expectedTarget = null;
            return;
        }
        scrollState.expectedTarget = null;
        scrollState.pendingSource = element;
        if (scrollState.frame !== null) return;
        scrollState.frame = requestAnimationFrame(() => {
            scrollState.frame = null;
            const source = scrollState.pendingSource;
            scrollState.pendingSource = null;
            if (source) syncScrollFrom(source);
        });
    }

    function applyCodeEnhancements() {
        if (!preview) return;
        highlightAllCodeBlocks(preview);
    }

    let lastCaretAnchorLine = null;
    let caretSyncFrame = null;

    function caretLine() {
        const position = textarea.selectionStart ?? 0;
        let line = 1;
        for (let index = 0; index < position; index++) {
            if (textarea.value.charCodeAt(index) === 10) {
                line++;
            }
        }

        return line;
    }

    function findImageAnchor(line) {
        if (!preview) return null;
        const lineText = textarea.value.split('\n')[line - 1] ?? '';
        const match = lineText.trim().match(/^!\[[^\]]*\]\(([^)\s]+)(?:\s+["'][^"']*["'])?\)$/);
        if (!match) return null;

        const normalize = (url) => {
            try {
                return new URL(url, window.location.href).href;
            } catch {
                return url;
            }
        };
        const target = normalize(match[1]);
        for (const image of preview.querySelectorAll('img[src]')) {
            if (normalize(image.getAttribute('src')) === target) {
                return image;
            }
        }

        return null;
    }

    function findPreviewAnchor(line) {
        if (!preview) return null;
        const anchors = preview.querySelectorAll('[data-source-line]');
        if (anchors.length === 0) return null;

        let candidate = null;
        for (const anchor of anchors) {
            const start = Number(anchor.dataset.sourceLine);
            if (!Number.isFinite(start)) continue;
            if (start > line) {
                return candidate ?? anchor;
            }
            candidate = anchor;
        }

        return candidate ?? anchors[0];
    }

    function scrollPreviewToCaret() {
        if (!editorPaneRight || !preview || document.activeElement !== textarea) return;
        if (!isScrollableVisible(editorPaneRight)) return;

        const line = caretLine();
        const imageAnchor = findImageAnchor(line);
        const anchor = imageAnchor ?? findPreviewAnchor(line);
        if (!anchor) return;

        const anchorLine = imageAnchor ? `image-${line}` : Number(anchor.dataset.sourceLine);
        const paneRect = editorPaneRight.getBoundingClientRect();
        const anchorRect = anchor.getBoundingClientRect();
        const padding = 24;
        const visible = anchorRect.top >= paneRect.top + padding && anchorRect.top < paneRect.bottom - padding;

        if (lastCaretAnchorLine === anchorLine && visible) return;
        lastCaretAnchorLine = anchorLine;
        if (visible) return;

        const top = anchorRect.top - paneRect.top + editorPaneRight.scrollTop - padding;
        setScrollTop(editorPaneRight, top);
    }

    function scheduleCaretSync() {
        if (caretSyncFrame !== null) return;
        caretSyncFrame = requestAnimationFrame(() => {
            caretSyncFrame = null;
            scrollPreviewToCaret();
        });
    }

    let currentPreviewReq = 0;
    let previewAbortController = null;

    async function renderLivePreview() {
        const reqId = ++currentPreviewReq;
        if (previewAbortController) {
            previewAbortController.abort();
            previewAbortController = null;
        }

        const rawText = textarea.value;
        const len = rawText.trim().length;
        if (wordCount) {
            wordCount.innerText = `${len} 字`;
        }

        if (!rawText.trim()) {
            if (preview) {
                const previewScrollRatio = captureScrollRatio(editorPaneRight);
                preview.innerHTML = '<p class="text-stone-400 italic">预览区域就绪，请在左侧撰写内容...</p>';
                restoreScrollRatio(editorPaneRight, previewScrollRatio);
                scheduleCaretSync();
            }
            return;
        }

        if (!previewUrl) return;

        const abortCtrl = new AbortController();
        previewAbortController = abortCtrl;

        try {
            const formData = new FormData();
            formData.append('body_markdown', rawText);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (token) {
                formData.append('_token', token);
            }

            const res = await fetch(previewUrl, {
                method: 'POST',
                body: formData,
                signal: abortCtrl.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (reqId !== currentPreviewReq) {
                return;
            }

            if (res.ok) {
                const safeHtml = await res.text();
                if (reqId !== currentPreviewReq) {
                    return;
                }
                if (preview) {
                    const previewScrollRatio = captureScrollRatio(editorPaneRight);
                    preview.innerHTML = safeHtml;
                    applyCodeEnhancements();
                    restoreScrollRatio(editorPaneRight, previewScrollRatio);
                    scheduleCaretSync();
                }
            }
        } catch (e) {
            if (e.name === 'AbortError') return;
            console.error('Markdown 权威安全渲染请求异常:', e);
        }
    }

    let renderTimer = null;
    textarea.addEventListener('input', () => {
        clearTimeout(renderTimer);
        renderTimer = setTimeout(renderLivePreview, 150);
    });

    bindEditorShortcuts(form, textarea, historyManager, renderLivePreview);

    // 左右双栏滚动同步：按比例对齐，避免隐藏面板和程序滚动触发回环
    if (editorPaneRight) {
        textarea.addEventListener('scroll', () => handleScroll(textarea), { passive: true });
        editorPaneRight.addEventListener('scroll', () => handleScroll(editorPaneRight), { passive: true });
    }

    // 光标移动时按源码行定位右侧预览块，图片或代码块撑高时仍能对齐
    ['keyup', 'click', 'select', 'focus'].forEach((eventName) => {
        textarea.addEventListener(eventName, scheduleCaretSync);
    });
    document.addEventListener('selectionchange', () => {
        if (document.activeElement === textarea) {
            scheduleCaretSync();
        }
    });
    preview?.addEventListener('load', (event) => {
        if (event.target instanceof HTMLImageElement) {
            lastCaretAnchorLine = null;
            scheduleCaretSync();
        }
    }, true);

    bindToolbar({
        wrapper,
        textarea,
        historyManager,
        renderLivePreview,
        editorGrid,
        editorPaneLeft,
        editorPaneRight,
        onLayoutChange: () => {
            requestAnimationFrame(() => syncScrollFrom(textarea));
        },
    });

    const picker = document.getElementById('post-media-picker');
    const editorStatus = wrapper.querySelector('[data-editor-media-status]');
    const pickerStatus = picker?.querySelector('[data-picker-media-status]');
    const uploadUrl = picker?.querySelector('[data-editor-media-upload]')?.dataset.editorMediaUpload;
    const pickerInput = picker?.querySelector('input[type=file]');
    let pickerSelection = null;
    let uploading = false;

    function selection() {
        return { value: textarea.value, start: textarea.selectionStart, end: textarea.selectionEnd };
    }

    async function insertImage(markdown, savedSelection) {
        if (picker?.getAttribute('aria-overlay') === 'true') {
            await window.HSOverlay?.getInstance(picker, true)?.element.close();
        }
        if (!textarea.isConnected) return;

        const range = savedSelection?.value === textarea.value ? savedSelection : selection();
        historyManager.pushState();
        textarea.setRangeText(markdown, range.start, range.end, 'end');
        historyManager.pushState();
        textarea.focus();
        renderLivePreview();
        editorStatus.textContent = '已插入图片。';
    }

    async function uploadImage(file, range, status) {
        if (uploading) return;
        uploading = true;
        if (pickerInput) pickerInput.disabled = true;
        status.textContent = '正在上传图片…';
        try {
            const { markdown, reused } = await uploadEditorImage(uploadUrl, file);
            await insertImage(markdown, range);
            if (reused) editorStatus.textContent = '已复用媒体库中的图片并插入正文。';
            if (status !== editorStatus) status.textContent = '';
        } catch (error) {
            status.textContent = error.message || '图片上传失败，请重试。';
            if (status !== editorStatus && picker?.getAttribute('aria-overlay') !== 'true') {
                editorStatus.textContent = status.textContent;
            }
        } finally {
            uploading = false;
            if (pickerInput) {
                pickerInput.value = '';
                pickerInput.disabled = false;
            }
        }
    }

    wrapper.querySelector('[data-open-media-picker]')?.addEventListener('click', () => {
        pickerSelection = selection();
        if (pickerStatus && !uploading) pickerStatus.textContent = '';
    });
    picker?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-media-insert]');
        if (button && !uploading) insertImage(button.dataset.mediaInsert, pickerSelection);
    });
    pickerInput?.addEventListener('change', () => {
        const file = pickerInput.files[0];
        if (file) uploadImage(file, pickerSelection, pickerStatus);
    });

    if (uploadUrl && dropOverlay) {
        form?.addEventListener('submit', (event) => {
            if (!uploading) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            editorStatus.textContent = '图片上传完成后即可保存。';
        }, true);
        textarea.addEventListener('dragover', (event) => {
            if (!event.dataTransfer.types.includes('Files')) return;
            event.preventDefault();
            dropOverlay.classList.remove('hidden');
        });
        textarea.addEventListener('dragleave', () => dropOverlay.classList.add('hidden'));
        textarea.addEventListener('drop', (event) => {
            dropOverlay.classList.add('hidden');
            const file = event.dataTransfer.files[0];
            if (!file) return;
            event.preventDefault();
            uploadImage(file, selection(), editorStatus);
        });
        textarea.addEventListener('paste', (event) => {
            const file = [...(event.clipboardData?.files || [])].find((entry) => entry.type.startsWith('image/'));
            if (!file) return;
            event.preventDefault();
            uploadImage(file, selection(), editorStatus);
        });
    }

    renderLivePreview();
}

// 自动扫描与挂载
export function autoInitPostEditors() {
    document.querySelectorAll('[data-post-editor]').forEach((el) => {
        initPostEditor(el);
    });
}
