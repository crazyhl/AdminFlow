<script>
    function getStoredTheme() {
        const stored = localStorage.getItem('theme');
        return (stored === 'light' || stored === 'dark') ? stored : 'system';
    }

    function applyTheme(theme) {
        const isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (isDark) {
            document.documentElement.classList.add('dark');
            document.documentElement.style.backgroundColor = '#191919';
            document.documentElement.style.colorScheme = 'dark';
        } else {
            document.documentElement.classList.remove('dark');
            document.documentElement.style.backgroundColor = '#fbfbfa';
            document.documentElement.style.colorScheme = 'light';
        }
        updateThemeUI(theme);
    }

    function setTheme(theme) {
        if (theme === 'system') {
            localStorage.removeItem('theme');
        } else {
            localStorage.setItem('theme', theme);
        }
        applyTheme(theme);
    }

    function updateThemeUI(theme) {
        ['light', 'system', 'dark'].forEach(t => {
            const btn = document.getElementById('theme-btn-' + t);
            if (btn) {
                if (t === theme) {
                    btn.className = 'p-1 px-1.5 rounded-md bg-white dark:bg-stone-700 text-stone-900 dark:text-stone-100 shadow-sm transition-colors';
                } else {
                    btn.className = 'p-1 px-1.5 rounded-md text-stone-400 hover:text-stone-700 dark:hover:text-stone-300 transition-colors';
                }
            }
        });
    }

    applyTheme(getStoredTheme());

    // 监听系统深浅色偏好动态变化
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (getStoredTheme() === 'system') {
            applyTheme('system');
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        updateThemeUI(getStoredTheme());
    });
</script>
