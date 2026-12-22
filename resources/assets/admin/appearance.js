document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-ascent-preview]').forEach((preview) => {
        const form = preview.closest('form');
        if (!form) {
            return;
        }

        const field = (id) => form.querySelector('#' + id);
        const title = field('chat_title');
        const message = field('welcome_message');
        const position = field('chat_position');
        const shape = field('button_shape');
        const size = field('button_size');
        const icon = field('button_icon');
        const iconSize = field('icon_size');
        const animation = field('launcher_animation');
        const banner = field('banner_text');
        const iconId = field('button_icon_attachment_id');
        const customImage = preview.querySelector('[data-ascent-custom-icon]');
        const previewTitle = preview.querySelector('[data-ascent-preview-title]');
        const previewMessage = preview.querySelector('[data-ascent-preview-message]');
        const previewBanner = preview.querySelector('[data-ascent-preview-banner]');

        const colors = {
            primary_color: '--ascent-chatbot-primary',
            button_text_color: '--ascent-chatbot-button-text',
            header_background_color: '--ascent-chatbot-header',
            header_text_color: '--ascent-chatbot-header-text',
            panel_background_color: '--ascent-chatbot-panel',
            message_background_color: '--ascent-chatbot-message-bg',
            message_text_color: '--ascent-chatbot-message-text',
        };

        const update = () => {
            for (const [id, variable] of Object.entries(colors)) {
                const input = field(id);
                if (input) {
                    preview.style.setProperty(variable, input.value);
                }
            }
            if (title && previewTitle) {
                previewTitle.textContent = title.value;
            }
            if (message && previewMessage) {
                previewMessage.textContent = message.value;
            }
            if (position) {
                preview.dataset.position = position.value;
            }
            if (shape) {
                preview.dataset.shape = shape.value;
            }
            if (size) {
                preview.dataset.size = size.value;
            }
            if (icon) {
                preview.dataset.icon = icon.value;
            }
            if (iconSize) {
                preview.style.setProperty('--ascent-chatbot-icon-size', `${iconSize.value}px`);
            }
            if (animation) {
                preview.dataset.animation = animation.value;
            }
            if (banner && previewBanner) {
                previewBanner.textContent = banner.value;
                previewBanner.hidden = banner.value.trim() === '';
            }
        };

        for (const id of Object.keys(colors)) {
            field(id)?.addEventListener('input', update);
        }
        title?.addEventListener('input', update);
        message?.addEventListener('input', update);
        position?.addEventListener('change', update);
        shape?.addEventListener('change', update);
        size?.addEventListener('change', update);
        icon?.addEventListener('change', update);
        iconSize?.addEventListener('input', update);
        animation?.addEventListener('change', update);
        banner?.addEventListener('input', update);

        form.querySelector('[data-ascent-select-icon]')?.addEventListener('click', (event) => {
            if (!window.wp?.media) {
                return;
            }
            const button = event.currentTarget;
            const frame = window.wp.media({
                title: button.dataset.title,
                button: { text: button.dataset.button },
                library: { type: 'image' },
                multiple: false,
            });
            frame.on('select', () => {
                const image = frame.state().get('selection').first()?.toJSON();
                if (!image) {
                    return;
                }
                iconId.value = String(image.id);
                customImage.src = image.sizes?.thumbnail?.url || image.url;
                icon.value = 'custom';
                update();
            });
            frame.open();
        });

        form.querySelector('[data-ascent-remove-icon]')?.addEventListener('click', () => {
            iconId.value = '0';
            customImage.removeAttribute('src');
            icon.value = 'chat';
            update();
        });
    });
});
