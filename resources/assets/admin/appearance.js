document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-ascent-preview]').forEach((preview) => {
        const form = preview.closest('form');
        if (!form) {
            return;
        }

        const color = form.querySelector('#primary_color');
        const message = form.querySelector('#welcome_message');
        const position = form.querySelector('#chat_position');
        const previewMessage = preview.querySelector('[data-ascent-preview-message]');

        const update = () => {
            if (color) {
                preview.style.setProperty('--ascent-chatbot-primary', color.value);
            }
            if (message && previewMessage) {
                previewMessage.textContent = message.value;
            }
            if (position) {
                preview.dataset.position = position.value;
            }
        };

        color?.addEventListener('input', update);
        message?.addEventListener('input', update);
        position?.addEventListener('change', update);
    });
});
