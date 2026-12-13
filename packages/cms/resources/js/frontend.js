import htmx from 'htmx.org';
import { highlightAllCodeBlocks } from './highlight.js';

window.htmx = htmx;

document.addEventListener('htmx:configRequest', (event) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (token) {
        event.detail.headers['X-CSRF-TOKEN'] = token;
    }
});

const toast = () => document.getElementById('af-toast');

function showToast(message, type = 'info') {
    const element = toast();
    if (!element) {
        return;
    }

    element.textContent = message;
    element.dataset.type = type;
    element.hidden = false;
    window.clearTimeout(showToast.timer);
    showToast.timer = window.setTimeout(() => {
        element.hidden = true;
    }, 4200);
}

document.addEventListener('showToast', (event) => {
    showToast(event.detail?.message ?? '', event.detail?.type ?? 'info');
});

function syncThemeToggle() {
    const dark = document.documentElement.dataset.theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-label', dark ? '切换到浅色模式' : '切换到深色模式');
    });
}

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-theme-toggle]') : null;
    if (!button) {
        return;
    }

    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try {
        localStorage.setItem('af-theme', next);
    } catch (_) {}
    syncThemeToggle();
});

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
    try {
        if (localStorage.getItem('af-theme') !== null) {
            return;
        }
    } catch (_) {
        return;
    }

    document.documentElement.dataset.theme = event.matches ? 'dark' : 'light';
    syncThemeToggle();
});

document.addEventListener('DOMContentLoaded', syncThemeToggle);

function highlightArticleCode() {
    document.querySelectorAll('main .prose').forEach(highlightAllCodeBlocks);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', highlightArticleCode);
} else {
    highlightArticleCode();
}

window.addEventListener('load', highlightArticleCode);
document.addEventListener('htmx:afterSwap', highlightArticleCode);
