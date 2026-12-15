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

// Compress large images in browser before upload to avoid Vercel 413 FUNCTION_PAYLOAD_TOO_LARGE
// Vercel rejects function requests >4.5 MB before Laravel runs; server allows 2 MB via max:2048
// This resizes/re-encodes photos so the submitted payload stays well under 4.5 MB
const MAX_IMAGE_EDGE = 1600;
const MAX_IMAGE_BYTES = 900 * 1024;

async function compressImageFile(file) {
    if (!file.type.startsWith('image/') || file.type === 'image/gif') {
        return file;
    }
    if (file.size <= MAX_IMAGE_BYTES) {
        return file;
    }
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, MAX_IMAGE_EDGE / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (!blob || blob.size >= file.size) {
            return file;
        }
        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
        return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
    } catch {
        return file;
    }
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const inputs = form.querySelectorAll('input[type="file"][name="profile_photo"], input[type="file"][name="logo"]');
    if (inputs.length === 0) {
        return;
    }
    event.preventDefault();
    for (const input of inputs) {
        const file = input.files?.[0];
        if (!file) {
            continue;
        }
        const compressed = await compressImageFile(file);
        if (compressed !== file) {
            const transfer = new DataTransfer();
            transfer.items.add(compressed);
            input.files = transfer.files;
        }
    }
    form.submit();
}, true);

// Initialize Alpine exactly once
if (!window.__omcmisAlpineStarted) {
    window.__omcmisAlpineStarted = true;
    Alpine.start();
}
