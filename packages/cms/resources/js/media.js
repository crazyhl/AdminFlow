export async function uploadEditorImage(url, file) {
    const data = new FormData();
    data.append('image', file);
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const response = await fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: data,
    });
    const payload = await response.json().catch(() => ({}));
    if (response.status === 419 || response.status === 401 || response.redirected) {
        throw new Error('登录已过期，请重新登录后上传。');
    }
    if (!response.ok || typeof payload.markdown !== 'string') {
        throw new Error(payload.errors?.image?.[0] || '上传失败，请重试。');
    }
    return payload;
}

function report(message, type) {
    document.body.dispatchEvent(new CustomEvent('showToast', { bubbles: true, detail: { message, type } }));
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-media-copy]');
    if (!button) return;

    try {
        await navigator.clipboard.writeText(button.dataset.mediaCopy);
        report('链接已复制', 'success');
    } catch {
        const field = document.createElement('textarea');
        field.value = button.dataset.mediaCopy;
        field.readOnly = true;
        field.className = 'sr-only';
        button.after(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        button.focus();
        report(copied ? '链接已复制' : '复制失败，请检查浏览器剪贴板权限。', copied ? 'success' : 'error');
    }
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-media-delete]');
    if (!button) return;

    const details = button.closest('.hs-overlay');
    const confirmation = document.getElementById(button.dataset.mediaDelete);
    if (details && confirmation) {
        await window.HSOverlay?.getInstance(details, true)?.element.close();
        window.HSOverlay?.getInstance(confirmation, true)?.element.open();
    }
});

function transferFile(event, form) {
    const files = (event.dataTransfer || event.clipboardData)?.files;
    if (!files?.length) return;
    event.preventDefault();
    if (form.hasAttribute('data-uploading')) return;

    const transfer = new DataTransfer();
    transfer.items.add(files[0]);
    form.elements.image.files = transfer.files;
    form.requestSubmit();
}

document.addEventListener('change', (event) => {
    const input = event.target.matches('[data-media-upload-form] input[name="image"]') ? event.target : null;
    if (input?.files.length && !input.form.hasAttribute('data-uploading')) {
        input.form.requestSubmit();
    }
});

document.addEventListener('dragover', (event) => {
    const zone = event.target.closest('[data-media-drop]');
    if (!zone || !event.dataTransfer.types.includes('Files')) return;
    event.preventDefault();
    zone.dataset.dragging = '';
});
document.addEventListener('dragleave', (event) => {
    const zone = event.target.closest('[data-media-drop]');
    if (zone && !zone.contains(event.relatedTarget)) delete zone.dataset.dragging;
});
document.addEventListener('drop', (event) => {
    const zone = event.target.closest('[data-media-drop]');
    if (!zone) return;
    delete zone.dataset.dragging;
    transferFile(event, zone.closest('form'));
});
document.addEventListener('paste', (event) => {
    const zone = event.target.closest('[data-media-drop]');
    if (zone) transferFile(event, zone.closest('form'));
});

document.addEventListener('htmx:beforeRequest', (event) => {
    const form = event.detail.elt;
    if (!form?.matches('[data-media-upload-form]')) return;
    if (form.hasAttribute('data-uploading')) {
        event.preventDefault();
        return;
    }
    form.dataset.uploading = '';
    form.querySelector('[role="status"]').textContent = '正在上传图片…';
});
document.addEventListener('htmx:afterRequest', (event) => {
    const form = event.detail.elt;
    if (!form?.matches('[data-media-upload-form]')) return;
    delete form.dataset.uploading;
    form.elements.image.value = '';
    const feedback = form.querySelector('[role="status"]');
    const status = event.detail.xhr.status;
    if (status === 422) return;
    feedback.textContent = event.detail.successful ? '' : '上传失败，请重试。';
});
