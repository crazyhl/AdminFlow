import 'preline';
import htmx from 'htmx.org';
import flatpickr from 'flatpickr';
import { Mandarin } from 'flatpickr/dist/l10n/zh.js';

// 挂载全局 flatpickr 实例并应用中文本地化
flatpickr.localize(Mandarin);
window.flatpickr = flatpickr;

// 挂载全局 htmx 实例
window.htmx = htmx;

// 1. 自动注入 Laravel CSRF Token
document.addEventListener('htmx:configRequest', (event) => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (csrfToken) {
        event.detail.headers['X-CSRF-TOKEN'] = csrfToken;
    }
});

const initialModalForms = new WeakMap();
const activeDynamicModalRequests = new WeakMap();

function rememberModalForms() {
    for (const modal of document.querySelectorAll('[data-reset-modal-form]')) {
        if (initialModalForms.has(modal)) {
            continue;
        }

        const form = modal.querySelector('form');
        if (form) {
            initialModalForms.set(modal, form.cloneNode(true));
        }
    }
}

function clearDynamicModalBody(dynamicBody) {
    const pendingXhr = activeDynamicModalRequests.get(dynamicBody);
    if (pendingXhr) {
        activeDynamicModalRequests.delete(dynamicBody);
        pendingXhr.abort();
    }

    const form = dynamicBody.querySelector('form');
    if (form) {
        htmx.trigger(form, 'htmx:abort');
    }

    dynamicBody.querySelectorAll('[data-hs-select]').forEach((select) => {
        window.HSSelect?.getInstance(select)?.destroy();
    });
    dynamicBody.innerHTML = '';
    if (dynamicBody.parentElement) {
        dynamicBody.parentElement.scrollTop = 0;
    }
}

// Capture server-rendered forms before Preline adds controls or HTMX renders errors.
rememberModalForms();
document.addEventListener('htmx:afterSwap', (event) => {
    const target = event.detail?.target;
    if (target instanceof Element && target.matches('[data-clear-modal-body]')) {
        const modal = target.closest('.hs-overlay');
        const loadedTitle = target.querySelector('[data-modal-title]')?.getAttribute('data-modal-title');
        const titleEl = modal?.querySelector('[data-modal-title-target]');
        if (titleEl && loadedTitle) {
            titleEl.textContent = loadedTitle;
        }
    }

    rememberModalForms();
    window.HSStaticMethods?.autoInit();
});

document.addEventListener('click', (event) => {
    const overlayLink = event.target instanceof Element ? event.target.closest('a[data-hs-overlay]') : null;
    if (overlayLink && (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0)) {
        event.stopPropagation();
        return;
    }

    const trigger = event.target instanceof Element ? event.target.closest('[data-hs-overlay][data-modal-title]') : null;
    if (!trigger) {
        return;
    }

    const selector = trigger.getAttribute('data-hs-overlay');
    const modal = selector ? document.querySelector(selector) : null;
    const titleEl = modal?.querySelector('[data-modal-title-target]');
    if (titleEl && trigger.dataset.modalTitle) {
        titleEl.textContent = trigger.dataset.modalTitle;
    }
    const dynamicBody = modal?.querySelector('[data-clear-modal-body]');
    if (dynamicBody) {
        clearDynamicModalBody(dynamicBody);
    }
}, true);

document.addEventListener('htmx:beforeRequest', (event) => {
    const target = event.detail?.target;
    if (!(target instanceof Element) || !target.matches('[data-clear-modal-body]')) {
        return;
    }

    const prevXhr = activeDynamicModalRequests.get(target);
    if (prevXhr && prevXhr !== event.detail.xhr) {
        prevXhr.abort();
    }
    activeDynamicModalRequests.set(target, event.detail.xhr);
});

document.addEventListener('htmx:afterRequest', (event) => {
    const target = event.detail?.target;
    if (target instanceof Element && activeDynamicModalRequests.get(target) === event.detail.xhr) {
        activeDynamicModalRequests.delete(target);
    }
});

document.addEventListener('close.hs.overlay', (event) => {
    if (event.target instanceof Element && event.target.getAttribute('aria-overlay') === 'true') {
        return;
    }

    const dynamicBody = event.target instanceof Element ? event.target.querySelector('[data-clear-modal-body]') : null;
    if (dynamicBody) {
        clearDynamicModalBody(dynamicBody);
        return;
    }

    const initial = initialModalForms.get(event.target);
    if (!initial) {
        return;
    }

    const form = event.target.querySelector('form');
    if (!form) {
        return;
    }

    const replacement = initial.cloneNode(true);
    form.replaceWith(replacement);
    replacement.parentElement.scrollTop = 0;
    htmx.process(replacement);
    window.HSStaticMethods?.autoInit();
});

// 3. 允许 HTTP 422 校验失败与 HTTP 409 并发冲突响应正常执行 DOM Swap，并拦截迟到或已关闭动态弹窗的陈旧响应
document.addEventListener('htmx:beforeSwap', (event) => {
    const target = event.detail?.target;
    if (target instanceof Element && target.matches('[data-clear-modal-body]')) {
        const modal = target.closest('.hs-overlay');
        const isStale = activeDynamicModalRequests.get(target) !== event.detail.xhr;
        const isClosed = modal instanceof Element && modal.getAttribute('aria-overlay') !== 'true';
        if (isStale || isClosed) {
            event.detail.shouldSwap = false;
            return;
        }
    }

    const status = event.detail.xhr.status;
    if (status === 422 || status === 409) {
        event.detail.shouldSwap = true;
        event.detail.isError = false;
    }
});

// 4. 会话过期与未认证拦截 (401 / 419) 平滑跳转登录页
document.addEventListener('htmx:responseError', (event) => {
    const status = event.detail.xhr.status;
    if (status === 401 || status === 419) {
        window.location.href = '/admin/login';
    }
});

// 5. 支持服务端通过 HX-Trigger 响应头触发全局 Toast 消息 (含 HTTP Header Mojibake 兼容还原)
document.addEventListener('showToast', (event) => {
    const detail = event.detail || {};
    let message = detail.message;
    if (window.showToast && message) {
        try {
            if (/[\u0080-\u00ff]/.test(message)) {
                const bytes = Uint8Array.from([...message].map((c) => c.charCodeAt(0)));
                const decoded = new TextDecoder('utf-8').decode(bytes);
                if (decoded && !decoded.includes('\ufffd')) {
                    message = decoded;
                }
            }
        } catch (_) {}
        window.showToast(message, detail.type || 'info');
    }
});

for (const [saved, refresh] of [['taxonomySaved', 'taxonomyRefresh'], ['navigationSaved', 'navigationRefresh'], ['mediaSaved', 'mediaRefresh'], ['commentsSaved', 'commentsRefresh']]) {
    document.addEventListener(saved, async (event) => {
        const id = event.detail.overlay;
        const overlay = id && document.getElementById(id);
        if (overlay) {
            await window.HSOverlay?.getInstance(overlay, true)?.element.close();
        }

        document.body.dispatchEvent(new CustomEvent(refresh, { bubbles: true }));
    });
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.isComposing && event.target.matches('[data-select-search]')) {
        event.preventDefault();
    }
});

document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-navigation-form] input[name="kind"]')) {
        return;
    }

    for (const field of event.target.form.querySelectorAll('[data-navigation-target]')) {
        field.hidden = field.dataset.navigationTarget !== event.target.value;
    }
});

document.addEventListener('htmx:afterRequest', (event) => {
    const { elt, successful } = event.detail;
    if (!successful || !elt?.matches('[data-reset-post-filters], [data-reset-filters]')) {
        return;
    }

    const form = elt.closest('form');
    form.querySelector('input[name="search"]').value = '';
    form.querySelectorAll('select').forEach((select) => {
        select.value = '';
        window.HSSelect?.getInstance(select)?.setValue('');
    });
});

// 6. 支持文章保存成功后自动更新隐藏域版本号与界面徽章 (无刷新零闪白)
document.addEventListener('postSaved', (event) => {
    const detail = event.detail || {};
    if (detail.version !== undefined) {
        // 同步更新页面所有 lock_version 隐藏域（包括主编辑表单及删除二次确认弹窗）
        document.querySelectorAll('input[name="lock_version"]').forEach((input) => {
            input.value = detail.version;
        });

        // 同步更新删除模态窗 form 的 action URL 中的 lock_version 查询参数
        document.querySelectorAll('form[action*="lock_version="]').forEach((form) => {
            try {
                const url = new URL(form.action, window.location.origin);
                url.searchParams.set('lock_version', detail.version);
                form.action = url.pathname + url.search;
            } catch (_) {}
        });

        const badge = document.getElementById('post-version-badge');
        if (badge) {
            badge.innerText = `v${detail.version}`;
        }
        const alertContainer = document.getElementById('form-alert-container');
        if (alertContainer) {
            alertContainer.innerHTML = '';
        }
    }
});

// 6. 全局自动初始化 Flatpickr 日期时间选择器 (支持首次渲染与 HTMX 局部置换)
const initFlatpickrInputs = () => {
    document.querySelectorAll('[data-flatpickr]').forEach((el) => {
        if (!el._flatpickr) {
            flatpickr(el, {
                enableTime: true,
                dateFormat: 'Y-m-d H:i',
                time_24hr: true,
                allowInput: true,
                defaultDate: el.value || new Date(),
                locale: Mandarin
            });
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFlatpickrInputs);
} else {
    initFlatpickrInputs();
}
document.addEventListener('htmx:afterSwap', initFlatpickrInputs);
window.addEventListener('load', initFlatpickrInputs);
