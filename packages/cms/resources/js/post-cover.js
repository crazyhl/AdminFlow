const clamp = (value) => Math.max(0, Math.min(100, Math.round(value)));

function closePicker() {
    const modal = document.getElementById('post-cover-picker');
    if (modal) {
        window.HSOverlay?.getInstance(modal, true)?.element.close();
    }
}

function initCover(root) {
    if (!root || root.dataset.coverReady === '1') return;
    root.dataset.coverReady = '1';

    const preview = root.querySelector('[data-cover-preview]');
    const image = root.querySelector('[data-cover-image]');
    const placeholder = root.querySelector('[data-cover-placeholder]');
    const marker = root.querySelector('[data-cover-marker]');
    const mediaId = root.querySelector('[data-cover-media-id]');
    const focusX = root.querySelector('[data-cover-focus-x]');
    const focusY = root.querySelector('[data-cover-focus-y]');
    const removeCover = root.querySelector('[data-cover-remove]');
    const alt = root.querySelector('input[name="cover_alt"]');
    const reset = root.querySelector('[data-cover-reset]');
    const clear = root.querySelector('[data-cover-clear]');

    if (!preview || !image || !focusX || !focusY || !mediaId || !removeCover) return;

    const hasImage = () => Boolean(image.getAttribute('src'));
    let dragging = false;

    function applyFocus(x, y) {
        const nextX = clamp(Number(x));
        const nextY = clamp(Number(y));
        focusX.value = String(nextX);
        focusY.value = String(nextY);
        image.style.objectPosition = `${nextX}% ${nextY}%`;
        if (marker) {
            marker.style.left = `${nextX}%`;
            marker.style.top = `${nextY}%`;
            marker.classList.toggle('hidden', !hasImage());
        }
    }

    function syncVisibility() {
        const visible = hasImage();
        image.classList.toggle('hidden', !visible);
        placeholder?.classList.toggle('hidden', visible);
        placeholder?.classList.toggle('flex', !visible);
        marker?.classList.toggle('hidden', !visible);
    }

    function updateFromPointer(event) {
        const rect = preview.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) return;
        applyFocus(((event.clientX - rect.left) / rect.width) * 100, ((event.clientY - rect.top) / rect.height) * 100);
    }

    preview.addEventListener('pointerdown', (event) => {
        if (!hasImage()) return;
        dragging = true;
        preview.setPointerCapture?.(event.pointerId);
        updateFromPointer(event);
    });
    preview.addEventListener('pointermove', (event) => {
        if (dragging) updateFromPointer(event);
    });
    preview.addEventListener('pointerup', () => {
        dragging = false;
    });
    preview.addEventListener('pointercancel', () => {
        dragging = false;
    });

    const handleKeys = (event) => {
        if (!hasImage()) return;
        const step = event.shiftKey ? 5 : 1;
        const keyMap = {
            ArrowLeft: [-step, 0],
            ArrowRight: [step, 0],
            ArrowUp: [0, -step],
            ArrowDown: [0, step],
        };
        const delta = keyMap[event.key];
        if (!delta) return;
        event.preventDefault();
        applyFocus(Number(focusX.value) + delta[0], Number(focusY.value) + delta[1]);
    };
    preview.addEventListener('keydown', handleKeys);
    marker?.addEventListener('keydown', handleKeys);

    reset?.addEventListener('click', () => applyFocus(50, 50));

    clear?.addEventListener('click', () => {
        mediaId.value = '';
        removeCover.value = '1';
        image.removeAttribute('src');
        if (alt) alt.value = '';
        applyFocus(50, 50);
        syncVisibility();
    });

    root.__coverSelect = (thumb, id) => {
        mediaId.value = id;
        removeCover.value = '0';
        image.setAttribute('src', thumb);
        applyFocus(50, 50);
        syncVisibility();
    };

    applyFocus(focusX.value || 50, focusY.value || 50);
    syncVisibility();
}

function initAll() {
    document.querySelectorAll('[data-post-cover]').forEach(initCover);
}

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-cover-pick]') : null;
    if (!button) return;

    const root = document.querySelector('[data-post-cover]');
    const thumb = button.getAttribute('data-cover-thumb');
    const id = button.getAttribute('data-cover-id');
    if (!root || !thumb || !id || typeof root.__coverSelect !== 'function') return;

    root.__coverSelect(thumb, id);
    closePicker();
});

initAll();
document.addEventListener('DOMContentLoaded', initAll);
document.addEventListener('htmx:afterSwap', initAll);
