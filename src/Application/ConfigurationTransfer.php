<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Application;

use Ascent\Chatbot\Core\Activator;
use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;
use Ascent\Chatbot\Infrastructure\Persistence\MenuStore;
use Ascent\Chatbot\Infrastructure\Persistence\RulesStore;
use Ascent\Chatbot\Infrastructure\Persistence\SettingsStore;
use Ascent\Chatbot\Infrastructure\Persistence\WhatsAppStore;

final class ConfigurationTransfer
{
    public function export(): array
    {
        $settings = (new SettingsStore())->settings();
        return [
            'format' => 'ascent-chatbot-config',
            'format_version' => 1,
            'options' => [
                'settings' => ['setup_completed' => (bool) $settings['setup_completed'], 'chatbot_enabled' => (bool) $settings['chatbot_enabled']],
                'business' => (new SettingsStore())->business(),
                'appearance' => (new AppearanceStore())->get(),
                'rules' => (new RulesStore())->get(),
                'menus' => (new MenuStore())->get(),
                'whatsapp' => (new WhatsAppStore())->get(),
            ],
        ];
    }

    public function parse(string $json): array
    {
        if (strlen($json) > 262144) {
            throw new \InvalidArgumentException('El archivo supera el límite de 256 KB.');
        }
        try {
            $package = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('El archivo no contiene JSON válido.', 0, $exception);
        }
        if (! is_array($package) || ($package['format'] ?? null) !== 'ascent-chatbot-config'
            || ($package['format_version'] ?? null) !== 1 || ! is_array($package['options'] ?? null)) {
            throw new \InvalidArgumentException('El archivo no es una configuración compatible de ASCENT Chatbot.');
        }
        $options = $package['options'];
        foreach (['settings', 'business', 'appearance', 'rules', 'menus', 'whatsapp'] as $section) {
            if (! is_array($options[$section] ?? null)) {
                throw new \InvalidArgumentException('Falta una sección de configuración: ' . $section . '.');
            }
        }

        $settings = $options['settings'];
        $this->boolean($settings, 'setup_completed');
        $this->boolean($settings, 'chatbot_enabled');

        $business = $options['business'];
        $email = $this->text($business, 'contact_email', 254);
        if ($email !== '' && ! is_email($email)) {
            throw new \InvalidArgumentException('El correo de contacto no es válido.');
        }
        $cleanBusiness = [
            'name' => $this->text($business, 'name', 100),
            'description' => $this->text($business, 'description', 2000, false, true),
            'contact_email' => $email,
        ];

        $appearance = $options['appearance'];
        $cleanAppearance = [];
        foreach (['primary_color', 'header_background_color', 'header_text_color', 'panel_background_color', 'message_background_color', 'message_text_color', 'button_text_color'] as $key) {
            $color = $this->text($appearance, $key, 7, true);
            if (! preg_match('/^#[0-9a-fA-F]{6}$/D', $color)) {
                throw new \InvalidArgumentException('La configuración contiene un color no válido.');
            }
            $cleanAppearance[$key] = $color;
        }
        $cleanAppearance['chat_title'] = $this->text($appearance, 'chat_title', 80, true);
        $cleanAppearance['welcome_message'] = $this->text($appearance, 'welcome_message', 500);
        $cleanAppearance['position'] = $this->choice($appearance, 'position', ['left', 'right']);
        $cleanAppearance['button_shape'] = $this->choice($appearance, 'button_shape', ['circle', 'rounded', 'square']);
        $cleanAppearance['button_size'] = $this->choice($appearance, 'button_size', ['small', 'medium', 'large']);
        $iconSize = $appearance['icon_size'] ?? 28;
        if (! is_int($iconSize) || $iconSize < 16 || $iconSize > 56) {
            throw new \InvalidArgumentException('El tamaño del icono no es válido.');
        }
        $cleanAppearance['icon_size'] = $iconSize;
        $cleanAppearance['launcher_animation'] = isset($appearance['launcher_animation'])
            ? $this->choice($appearance, 'launcher_animation', ['sway', 'none']) : 'sway';
        $cleanAppearance['banner_text'] = isset($appearance['banner_text'])
            ? $this->text($appearance, 'banner_text', 80) : '';
        $icon = $this->choice($appearance, 'button_icon', ['chat', 'sparkle', 'cart', 'custom']);
        $cleanAppearance['button_icon'] = $icon === 'custom' ? 'chat' : $icon;
        $cleanAppearance['button_icon_attachment_id'] = 0;

        $rules = $options['rules'];
        $cleanRules = ['fallback_response' => $this->text($rules, 'fallback_response', 1000, true, true), 'rules' => []];
        if (! is_array($rules['rules'] ?? null) || ! array_is_list($rules['rules']) || count($rules['rules']) > 100) {
            throw new \InvalidArgumentException('La lista de reglas no es válida.');
        }
        $ruleIds = [];
        foreach ($rules['rules'] as $rule) {
            if (! is_array($rule) || ! is_array($rule['keywords'] ?? null) || ! array_is_list($rule['keywords'])
                || count($rule['keywords']) < 1 || count($rule['keywords']) > 20) {
                throw new \InvalidArgumentException('Una regla no es válida.');
            }
            $id = $this->identifier($rule, 'id');
            if (isset($ruleIds[$id])) {
                throw new \InvalidArgumentException('Hay identificadores de reglas repetidos.');
            }
            $ruleIds[$id] = true;
            $priority = $rule['priority'] ?? null;
            if (! is_int($priority) || $priority < 0 || $priority > 1000) {
                throw new \InvalidArgumentException('Una prioridad de regla no es válida.');
            }
            $keywords = [];
            foreach ($rule['keywords'] as $keyword) {
                $keywords[] = $this->text(['value' => $keyword], 'value', 80, true);
            }
            $cleanRules['rules'][] = [
                'id' => $id,
                'name' => $this->text($rule, 'name', 80, true),
                'keywords' => array_values(array_unique($keywords)),
                'response' => $this->text($rule, 'response', 1000, true, true),
                'priority' => $priority,
                'enabled' => $this->boolean($rule, 'enabled'),
            ];
        }

        $menus = $options['menus'];
        if (! is_array($menus['menus'] ?? null) || ! array_is_list($menus['menus']) || count($menus['menus']) > 20) {
            throw new \InvalidArgumentException('La lista de menús no es válida.');
        }
        $cleanMenus = ['root_menu_id' => $this->text($menus, 'root_menu_id', 100), 'menus' => []];
        $menuIds = [];
        foreach ($menus['menus'] as $menu) {
            if (! is_array($menu) || ! is_array($menu['options'] ?? null) || ! array_is_list($menu['options']) || count($menu['options']) > 12) {
                throw new \InvalidArgumentException('Un menú no es válido.');
            }
            $id = $this->identifier($menu, 'id');
            if (isset($menuIds[$id])) {
                throw new \InvalidArgumentException('Hay identificadores de menús repetidos.');
            }
            $menuIds[$id] = true;
            $cleanMenu = [
                'id' => $id,
                'title' => $this->text($menu, 'title', 80, true),
                'prompt' => $this->text($menu, 'prompt', 500, true, true),
                'options' => [],
            ];
            $optionIds = [];
            foreach ($menu['options'] as $option) {
                if (! is_array($option)) {
                    throw new \InvalidArgumentException('Un botón de menú no es válido.');
                }
                $optionId = $this->identifier($option, 'id');
                if (isset($optionIds[$optionId])) {
                    throw new \InvalidArgumentException('Hay botones repetidos en un menú.');
                }
                $optionIds[$optionId] = true;
                $destination = $this->text(['destination_url' => $option['destination_url'] ?? ''], 'destination_url', 500);
                $normalized = (new MenuDestination())->normalize($destination);
                if ($destination !== '' && $normalized === '') {
                    throw new \InvalidArgumentException('Un enlace de menú no es válido.');
                }
                $cleanOption = [
                    'id' => $optionId,
                    'label' => $this->text($option, 'label', 60, true),
                    'response' => $this->text(['response' => $option['response'] ?? ''], 'response', 1000, false, true),
                    'next_menu_id' => $this->text(['next_menu_id' => $option['next_menu_id'] ?? ''], 'next_menu_id', 100),
                    'product_query' => $this->text(['product_query' => $option['product_query'] ?? ''], 'product_query', 120),
                    'destination_url' => $normalized,
                ];
                if ($normalized !== '' && ($cleanOption['response'] !== '' || $cleanOption['next_menu_id'] !== '' || $cleanOption['product_query'] !== '')) {
                    throw new \InvalidArgumentException('Un enlace de menú combina acciones incompatibles.');
                }
                if ($normalized === '' && $cleanOption['response'] === '' && $cleanOption['next_menu_id'] === '' && $cleanOption['product_query'] === '') {
                    throw new \InvalidArgumentException('Un botón de menú no tiene acción.');
                }
                $cleanMenu['options'][] = $cleanOption;
            }
            $cleanMenus['menus'][] = $cleanMenu;
        }
        if ($cleanMenus['root_menu_id'] !== '' && ! isset($menuIds[$cleanMenus['root_menu_id']])) {
            throw new \InvalidArgumentException('El menú principal no existe.');
        }
        foreach ($cleanMenus['menus'] as $menu) {
            foreach ($menu['options'] as $option) {
                if ($option['next_menu_id'] !== '' && ! isset($menuIds[$option['next_menu_id']])) {
                    throw new \InvalidArgumentException('Un botón apunta a un menú inexistente.');
                }
            }
        }

        $whatsApp = $options['whatsapp'];
        $this->boolean($whatsApp, 'enabled');
        $rawNumber = $this->text($whatsApp, 'number', 30);
        $number = (new WhatsAppLink())->normalizeNumber($rawNumber);
        if ($rawNumber !== '' && $number === '') {
            throw new \InvalidArgumentException('El número de WhatsApp no es válido.');
        }
        $cleanWhatsApp = ['enabled' => false, 'number' => $number, 'message' => $this->text($whatsApp, 'message', 500, false, true)];

        return [
            Activator::OPTION_NAME => ['plugin_version' => ASCENT_CHATBOT_VERSION, 'setup_completed' => $settings['setup_completed'], 'chatbot_enabled' => false],
            SettingsStore::BUSINESS_OPTION => $cleanBusiness,
            AppearanceStore::OPTION_NAME => $cleanAppearance,
            RulesStore::OPTION_NAME => $cleanRules,
            MenuStore::OPTION_NAME => $cleanMenus,
            WhatsAppStore::OPTION_NAME => $cleanWhatsApp,
        ];
    }

    public function apply(array $options): void
    {
        foreach ($options as $name => $value) {
            update_option($name, $value, false);
        }
    }

    private function text(array $values, string $key, int $max, bool $required = false, bool $multiline = false): string
    {
        if (! is_string($values[$key] ?? null)) {
            throw new \InvalidArgumentException('Un campo de configuración no es válido: ' . $key . '.');
        }
        $value = $multiline ? sanitize_textarea_field($values[$key]) : sanitize_text_field($values[$key]);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($length > $max || ($required && $value === '')) {
            throw new \InvalidArgumentException('Un campo de configuración supera su límite: ' . $key . '.');
        }
        return $value;
    }

    private function choice(array $values, string $key, array $choices): string
    {
        $value = $values[$key] ?? null;
        if (! is_string($value) || ! in_array($value, $choices, true)) {
            throw new \InvalidArgumentException('Una opción de configuración no es válida: ' . $key . '.');
        }
        return $value;
    }

    private function boolean(array $values, string $key): bool
    {
        if (! is_bool($values[$key] ?? null)) {
            throw new \InvalidArgumentException('Una opción de configuración no es válida: ' . $key . '.');
        }
        return $values[$key];
    }

    private function identifier(array $values, string $key): string
    {
        $id = $this->text($values, $key, 100, true);
        if (! preg_match('/^[A-Za-z0-9_-]+$/D', $id)) {
            throw new \InvalidArgumentException('Un identificador de configuración no es válido.');
        }
        return $id;
    }
}
