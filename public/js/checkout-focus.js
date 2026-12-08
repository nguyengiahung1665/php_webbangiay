document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#checkout-form');
    if (!form) return;
    const header = document.querySelector('[data-site-header]');
    function reveal() {
        const field = form.querySelector('[aria-invalid="true"]:not(:disabled)');
        if (!field) return;
        field.focus({preventScroll: true});
        const group = field.closest('.form-group') || field;
        const offset = (header?.offsetHeight || 0) + 16;
        const top = window.scrollY + group.getBoundingClientRect().top - offset;
        window.scrollTo({top: Math.max(0, top), behavior: 'instant'});
    }
    document.addEventListener('submit', event => {
        if (event.target === form && event.defaultPrevented) requestAnimationFrame(reveal);
    });
    if (form.querySelector('[aria-invalid="true"]')) requestAnimationFrame(reveal);
});
