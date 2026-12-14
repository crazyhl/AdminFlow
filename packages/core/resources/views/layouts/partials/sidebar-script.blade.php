<script>
    if (localStorage.getItem('sidebar_mode') === 'mini') {
        document.documentElement.classList.add('sidebar-mini');
    }

    // 侧边栏 Mini 模式切换
    function toggleSidebarMini() {
        const isMini = document.documentElement.classList.toggle('sidebar-mini');
        localStorage.setItem('sidebar_mode', isMini ? 'mini' : 'expanded');
        updateSidebarMiniUI();
    }

    function updateSidebarMiniUI() {
        const isMini = document.documentElement.classList.contains('sidebar-mini');
        const icon = document.getElementById('sidebar-mini-icon');
        if (icon) {
            if (isMini) {
                icon.className = 'bi bi-layout-sidebar-inset text-stone-900 dark:text-stone-100 text-sm';
            } else {
                icon.className = 'bi bi-layout-sidebar-inset-reverse text-stone-400 hover:text-stone-700 dark:hover:text-stone-200 text-sm';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', updateSidebarMiniUI);
</script>
