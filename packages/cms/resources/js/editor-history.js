export class HistoryManager {
    constructor(textarea) {
        this.textarea = textarea;
        this.undoStack = [];
        this.redoStack = [];
        this.saveTimer = null;
        this.isApplying = false;
        this.pushState();
        this.bindEvents();
    }

    pushState() {
        if (this.saveTimer) {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
        }
        const val = this.textarea.value;
        const start = this.textarea.selectionStart;
        const end = this.textarea.selectionEnd;
        if (this.undoStack.length > 0) {
            const last = this.undoStack[this.undoStack.length - 1];
            if (last.value === val) return;
        }
        this.undoStack.push({ value: val, start, end });
        this.redoStack = [];
        if (this.undoStack.length > 100) this.undoStack.shift();
    }

    flush() {
        if (this.saveTimer) {
            this.pushState();
        }
    }

    undo() {
        if (this.undoStack.length <= 1) return;
        this.isApplying = true;
        try {
            const current = this.undoStack.pop();
            this.redoStack.push(current);
            const prev = this.undoStack[this.undoStack.length - 1];
            this.applyState(prev);
            this.textarea.dispatchEvent(new Event('input'));
        } finally {
            this.isApplying = false;
        }
    }

    redo() {
        if (this.redoStack.length === 0) return;
        this.isApplying = true;
        try {
            const next = this.redoStack.pop();
            this.undoStack.push(next);
            this.applyState(next);
            this.textarea.dispatchEvent(new Event('input'));
        } finally {
            this.isApplying = false;
        }
    }

    applyState(state) {
        this.textarea.setRangeText(state.value, 0, this.textarea.value.length, 'end');
        this.textarea.setSelectionRange(state.start, state.end);
    }

    bindEvents() {
        this.textarea.addEventListener('input', (e) => {
            if (this.isApplying || !e.isTrusted) return;
            this.redoStack = [];
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => {
                this.pushState();
            }, 300);
        });

        this.textarea.addEventListener('keydown', (e) => {
            const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
            const cmd = isMac ? e.metaKey : e.ctrlKey;
            if (cmd && !e.shiftKey && e.key.toLowerCase() === 'z') {
                e.preventDefault();
                this.flush();
                this.undo();
            } else if ((cmd && e.shiftKey && e.key.toLowerCase() === 'z') || (cmd && e.key.toLowerCase() === 'y')) {
                e.preventDefault();
                this.flush();
                this.redo();
            }
        });
    }
}
