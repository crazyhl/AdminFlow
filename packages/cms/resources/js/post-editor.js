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

    function applyCodeEnhancements() {
        if (!preview) return;
        highlightAllCodeBlocks(preview);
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
                preview.innerHTML = '<p class="text-stone-400 italic">预览区域就绪，请在左侧撰写内容...</p>';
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
                if (preview) {
                    preview.innerHTML = safeHtml;
                    applyCodeEnhancements();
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

    // 左右双栏滚动同步
    if (editorPaneRight) {
        let isSyncingLeft = false;
        let isSyncingRight = false;
        textarea.addEventListener('scroll', () => {
            if (isSyncingRight) return;
            isSyncingLeft = true;
            const percentage = textarea.scrollTop / (textarea.scrollHeight - textarea.clientHeight);
            editorPaneRight.scrollTop = percentage * (editorPaneRight.scrollHeight - editorPaneRight.clientHeight);
            setTimeout(() => (isSyncingLeft = false), 50);
        });

        editorPaneRight.addEventListener('scroll', () => {
            if (isSyncingLeft) return;
            isSyncingRight = true;
            const percentage = editorPaneRight.scrollTop / (editorPaneRight.scrollHeight - editorPaneRight.clientHeight);
            textarea.scrollTop = percentage * (textarea.scrollHeight - textarea.clientHeight);
            setTimeout(() => (isSyncingRight = false), 50);
        });
    }

    bindToolbar({ wrapper, textarea, historyManager, renderLivePreview, editorGrid, editorPaneLeft, editorPaneRight });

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
