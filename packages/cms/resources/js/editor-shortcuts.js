export function bindEditorShortcuts(form, textarea, historyManager, renderLivePreview) {
    textarea.addEventListener('keydown', (e) => {
        if (e.key === 'Tab') {
            e.preventDefault();
            historyManager.pushState();
            if (!document.execCommand('insertText', false, '  ')) {
                const start = textarea.selectionStart;
                const end = textarea.selectionEnd;
                textarea.setRangeText('  ', start, end, 'end');
            }
            historyManager.pushState();
            renderLivePreview();
        }
    });

    // 快捷键 Cmd+S / Ctrl+S 绑定到当前表单，杜绝向 window 重复挂载导致多次执行
    if (form) {
        form.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                e.stopPropagation();
                form.requestSubmit();
            }
        });

        // 监听表单异步请求状态切换保存按钮 loading 指示器
        const saveSpinner = document.getElementById('save-spinner');
        const saveIcon = document.getElementById('save-icon');
        const saveText = document.getElementById('save-text');

        form.addEventListener('htmx:beforeRequest', () => {
            historyManager.flush();
            saveSpinner?.classList.remove('hidden');
            saveIcon?.classList.add('hidden');
            if (saveText) saveText.innerText = '保存中...';
        });
        form.addEventListener('htmx:afterRequest', () => {
            saveSpinner?.classList.add('hidden');
            saveIcon?.classList.remove('hidden');
            if (saveText) saveText.innerText = '保存内容';
        });
    }
}
