document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement && event.target.matches('[data-avatar-image]')) {
        event.target.hidden = true;
    }
}, true);

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-avatar-image]').forEach(image => {
        if (image.complete && !image.naturalWidth) image.hidden = true;
    });
    document.querySelectorAll('[data-image-preview]').forEach(form => {
        const input = form.querySelector('input[type=file]');
        const image = form.querySelector('.upload-preview');
        const clear = form.querySelector('[data-clear-image]');
        let url;
        const refresh = () => {
            if (url) URL.revokeObjectURL(url);
            const file = input.files[0];
            url = file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ? URL.createObjectURL(file) : null;
            image.hidden = !url;
            if (url) image.src = url;
            else image.removeAttribute('src');
            if (clear) clear.hidden = !file;
        };
        input.addEventListener('change', refresh);
        clear?.addEventListener('click', () => {
            input.value = '';
            refresh();
        });
        image.addEventListener('error', () => { image.hidden = true; });
        window.addEventListener('pagehide', () => { if (url) URL.revokeObjectURL(url); });
        window.addEventListener('pageshow', refresh);
    });
});
