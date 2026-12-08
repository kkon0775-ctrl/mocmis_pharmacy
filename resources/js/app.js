import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

// Expose bundled libraries globally for inline Blade views and scripts
window.Alpine = Alpine;
window.Chart = Chart;
window.Swal = Swal;

// Global Keyboard Shortcut: Ctrl + K or Cmd + K to focus search
window.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'k') {
        const target = e.target;
        const isEditable = target && (
            target.tagName === 'INPUT' ||
            target.tagName === 'TEXTAREA' ||
            target.tagName === 'SELECT' ||
            target.isContentEditable ||
            Boolean(target.closest?.('[contenteditable=""], [contenteditable="true"], [contenteditable="plaintext-only"]'))
        );
        if (isEditable && target.id !== 'globalSearchInput') {
            return;
        }

        const searchInput = document.getElementById('globalSearchInput');
        if (searchInput && searchInput.offsetParent !== null) {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        }
    }
});

// Initialize Alpine exactly once
if (!window.__omcmisAlpineStarted) {
    window.__omcmisAlpineStarted = true;
    Alpine.start();
}
