export function bindToolbar({ wrapper, textarea, historyManager, renderLivePreview, editorGrid, editorPaneLeft, editorPaneRight }) {
    function insertSyntax(prefix, suffix) {
        historyManager.pushState();
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selectedText = textarea.value.substring(start, end);
        const replacement = prefix + selectedText + suffix;

        if (!document.execCommand('insertText', false, replacement)) {
            textarea.setRangeText(replacement, start, end, 'end');
        }

        textarea.focus();
        if (selectedText.length > 0) {
            textarea.selectionStart = start + prefix.length;
            textarea.selectionEnd = start + prefix.length + selectedText.length;
        } else {
            textarea.selectionStart = textarea.selectionEnd = start + prefix.length;
        }
        historyManager.pushState();
        renderLivePreview();
    }

    function insertTable() {
        const tableTemplate = "\n| 标题 1 | 标题 2 | 标题 3 |\n| :--- | :--- | :--- |\n| 单元格 | 单元格 | 单元格 |\n";
        insertSyntax(tableTemplate, "");
    }

    function switchMode(mode) {
        const btnSplit = document.getElementById('btn-mode-split');
        const btnEdit = document.getElementById('btn-mode-edit');
        const btnPreview = document.getElementById('btn-mode-preview');

        [btnSplit, btnEdit, btnPreview].forEach((b) => {
            if (b) {
                b.className = 'px-2 py-0.5 rounded-md font-medium text-stone-500 hover:text-stone-900 dark:hover:text-stone-100';
            }
        });

        const activeClass = 'px-2 py-0.5 rounded-md font-medium bg-white dark:bg-[#191919] text-stone-900 dark:text-stone-100 shadow-2xs';

        if (mode === 'split') {
            if (btnSplit) btnSplit.className = activeClass;
            if (editorGrid) editorGrid.className = 'grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-stone-200/70 dark:divide-stone-800 flex-1 min-h-[580px]';
            if (editorPaneLeft) editorPaneLeft.style.display = 'flex';
            if (editorPaneRight) editorPaneRight.style.display = 'flex';
        } else if (mode === 'edit') {
            if (btnEdit) btnEdit.className = activeClass;
            if (editorGrid) editorGrid.className = 'flex flex-col flex-1 min-h-[580px]';
            if (editorPaneLeft) editorPaneLeft.style.display = 'flex';
            if (editorPaneRight) editorPaneRight.style.display = 'none';
        } else if (mode === 'preview') {
            if (btnPreview) btnPreview.className = activeClass;
            if (editorGrid) editorGrid.className = 'flex flex-col flex-1 min-h-[580px]';
            if (editorPaneLeft) editorPaneLeft.style.display = 'none';
            if (editorPaneRight) editorPaneRight.style.display = 'flex';
        }
    }

    function toggleFullscreen() {
        wrapper.classList.toggle('editor-fullscreen');
        if (wrapper.classList.contains('editor-fullscreen')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    }

    // 工具栏事件委托：按容器挂载并分发动作，兼容现有 onclick 或统一 data-action
    wrapper.addEventListener('click', (e) => {
        const actionBtn = e.target.closest('[data-action]');
        if (!actionBtn) return;
        const action = actionBtn.dataset.action;
        if (action === 'insert') {
            insertSyntax(actionBtn.dataset.prefix || '', actionBtn.dataset.suffix || '');
        } else if (action === 'table') {
            insertTable();
        } else if (action === 'mode') {
            switchMode(actionBtn.dataset.mode);
        } else if (action === 'fullscreen') {
            toggleFullscreen();
        }
    });

    // 仍兼容 window 辅助方法直接调用
    window.insertSyntax = insertSyntax;
    window.insertTable = insertTable;
    window.switchMode = switchMode;
    window.toggleFullscreen = toggleFullscreen;
}
