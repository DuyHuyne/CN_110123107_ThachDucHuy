document.querySelectorAll('.print').forEach(button => button.addEventListener('click', () => window.print()));

const error = document.querySelector('.error');
const serviceSelect = document.querySelector('#service-select');
const serviceError = document.querySelector('#service-error');
const scrollToService = () => {
    if (serviceError) serviceError.hidden = false;
	serviceSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
	serviceSelect.focus();
};
if (serviceSelect) {
	serviceSelect.addEventListener('invalid', scrollToService);
	serviceSelect.addEventListener('change', () => { if (serviceError) serviceError.hidden = true; });
	if (error && error.textContent.includes('khoa / dịch vụ')) scrollToService();
}

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('invalid', event => {
        const field = event.target;
        if (!(field instanceof HTMLElement) || form.querySelector(':invalid') !== field) return;
        window.setTimeout(() => {
            field.scrollIntoView({ behavior: 'smooth', block: 'center' });
            field.focus({ preventScroll: true });
        }, 0);
    }, true);
});

document.querySelectorAll('button[data-busy]').forEach(button => {
    button.form.addEventListener('submit', () => {
        if (button.form.checkValidity()) {
            button.textContent = button.dataset.busy;
            button.disabled = true;
        }
    });
});
