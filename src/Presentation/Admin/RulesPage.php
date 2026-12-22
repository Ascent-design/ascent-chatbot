<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Application\ChatResponder;
use Ascent\Chatbot\Infrastructure\Persistence\RulesStore;

final class RulesPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Reglas y respuestas', 'ascent-chatbot'),
            __('Reglas y respuestas', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-rules',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        $configuration = (new RulesStore())->get();
        $editId = isset($_GET['edit']) && is_string($_GET['edit'])
            ? sanitize_text_field(wp_unslash($_GET['edit'])) : '';
        $editing = $this->findRule($configuration['rules'], $editId);

        echo '<div class="wrap"><h1>' . esc_html__('Reglas y respuestas', 'ascent-chatbot') . '</h1>';
        if (isset($_GET['saved']) && $_GET['saved'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Cambios guardados.', 'ascent-chatbot') . '</p></div>';
        }
        echo '<p>' . esc_html__('El chatbot usa la primera regla activa que coincida. Las prioridades más altas se evalúan primero.', 'ascent-chatbot') . '</p>';
        $this->renderRulesTable($configuration['rules']);
        $this->renderRuleForm($editing);
        $this->renderFallbackForm((string) $configuration['fallback_response']);
        $this->renderTestForm($configuration);
        echo '</div>';
    }

    public function saveRule(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_rule');
        $store = new RulesStore();
        $configuration = $store->get();
        $id = sanitize_text_field($this->postedText('rule_id'));
        if ($id !== '' && $this->findRule($configuration['rules'], $id) === null) {
            wp_die(esc_html__('La regla ya no existe.', 'ascent-chatbot'));
        }
        if ($id === '' && count($configuration['rules']) >= 100) {
            wp_die(esc_html__('Se alcanzó el máximo de 100 reglas.', 'ascent-chatbot'));
        }

        $name = sanitize_text_field($this->postedText('rule_name'));
        $response = sanitize_textarea_field($this->postedText('rule_response'));
        $keywords = $this->parseKeywords($this->postedText('rule_keywords'));
        $priorityText = $this->postedText('rule_priority');
        if ($name === '' || $this->characterCount($name) > 80 || $response === '' || $this->characterCount($response) > 1000 || $keywords === []) {
            wp_die(esc_html__('Completa nombre, palabras clave y respuesta dentro de los límites indicados.', 'ascent-chatbot'));
        }
        if (! ctype_digit($priorityText) || (int) $priorityText > 1000) {
            wp_die(esc_html__('La prioridad debe estar entre 0 y 1000.', 'ascent-chatbot'));
        }

        $store->upsert([
            'id' => $id !== '' ? $id : wp_generate_uuid4(),
            'name' => $name,
            'keywords' => $keywords,
            'response' => $response,
            'priority' => (int) $priorityText,
            'enabled' => isset($_POST['rule_enabled']) && $_POST['rule_enabled'] === '1',
        ]);
        $this->redirect();
    }

    public function deleteRule(): void
    {
        $this->requirePermission();
        $id = sanitize_text_field($this->postedText('rule_id'));
        check_admin_referer('ascent_chatbot_delete_rule_' . $id);
        if ($id !== '') {
            (new RulesStore())->delete($id);
        }
        $this->redirect();
    }

    public function saveFallback(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_fallback');
        $response = sanitize_textarea_field($this->postedText('fallback_response'));
        if ($response === '' || strlen($response) > 2000) {
            wp_die(esc_html__('Escribe una respuesta de respaldo de hasta 1000 caracteres.', 'ascent-chatbot'));
        }
        (new RulesStore())->saveFallback($response);
        $this->redirect();
    }

    private function renderRulesTable(array $rules): void
    {
        $ordered = array_values(array_filter($rules, 'is_array'));
        usort($ordered, static fn (array $left, array $right): int => ((int) ($right['priority'] ?? 0)) <=> ((int) ($left['priority'] ?? 0)));
        echo '<h2>' . esc_html__('Reglas guardadas', 'ascent-chatbot') . '</h2>';
        if ($ordered === []) {
            echo '<p>' . esc_html__('Todavía no hay reglas. Crea una abajo.', 'ascent-chatbot') . '</p>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Nombre', 'ascent-chatbot') . '</th><th>' . esc_html__('Palabras clave', 'ascent-chatbot') . '</th><th>' . esc_html__('Prioridad', 'ascent-chatbot') . '</th><th>' . esc_html__('Estado', 'ascent-chatbot') . '</th><th>' . esc_html__('Acciones', 'ascent-chatbot') . '</th></tr></thead><tbody>';
        foreach ($ordered as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            $id = (string) ($rule['id'] ?? '');
            $url = add_query_arg(['page' => 'ascent-chatbot-rules', 'edit' => $id], admin_url('admin.php'));
            echo '<tr><td>' . esc_html((string) ($rule['name'] ?? '')) . '</td>';
            echo '<td>' . esc_html(implode(', ', is_array($rule['keywords'] ?? null) ? $rule['keywords'] : [])) . '</td>';
            echo '<td>' . esc_html((string) ($rule['priority'] ?? 0)) . '</td>';
            echo '<td>' . (! empty($rule['enabled']) ? esc_html__('Activa', 'ascent-chatbot') : esc_html__('Inactiva', 'ascent-chatbot')) . '</td>';
            echo '<td><a href="' . esc_url($url) . '">' . esc_html__('Editar', 'ascent-chatbot') . '</a> ';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">';
            echo '<input type="hidden" name="action" value="ascent_chatbot_delete_rule">';
            echo '<input type="hidden" name="rule_id" value="' . esc_attr($id) . '">';
            wp_nonce_field('ascent_chatbot_delete_rule_' . $id);
            echo '<button type="submit" class="button-link-delete">' . esc_html__('Borrar', 'ascent-chatbot') . '</button></form></td></tr>';
        }
        echo '</tbody></table>';
    }

    private function renderRuleForm(?array $rule): void
    {
        $editing = $rule !== null;
        echo '<h2>' . ($editing ? esc_html__('Editar regla', 'ascent-chatbot') : esc_html__('Nueva regla', 'ascent-chatbot')) . '</h2>';
        $this->openForm('ascent_chatbot_save_rule');
        echo '<input type="hidden" name="rule_id" value="' . esc_attr((string) ($rule['id'] ?? '')) . '">';
        echo '<table class="form-table" role="presentation"><tbody>';
        $this->textField('rule_name', __('Nombre', 'ascent-chatbot'), (string) ($rule['name'] ?? ''), 80);
        echo '<tr><th scope="row"><label for="rule_keywords">' . esc_html__('Palabras clave', 'ascent-chatbot') . '</label></th><td>';
        echo '<textarea id="rule_keywords" name="rule_keywords" class="large-text" rows="3" required>' . esc_textarea(implode("\n", $rule['keywords'] ?? [])) . '</textarea>';
        echo '<p class="description">' . esc_html__('Ejemplo con comas:', 'ascent-chatbot') . ' <code>envío gratis, horario de atención</code>.</p>';
        echo '<p class="description">' . esc_html__('O escribe una palabra o frase por línea:', 'ascent-chatbot') . '<br><code>envío gratis</code><br><code>horario de atención</code>. ';
        echo esc_html__('No hace falta una regla para «hola»: el bot ya saluda automáticamente.', 'ascent-chatbot') . ' ';
        echo esc_html__('Máximo 20 palabras o frases por regla.', 'ascent-chatbot') . '</p></td></tr>';
        echo '<tr><th scope="row"><label for="rule_response">' . esc_html__('Respuesta', 'ascent-chatbot') . '</label></th><td>';
        echo '<textarea id="rule_response" name="rule_response" class="large-text" rows="4" maxlength="1000" required>' . esc_textarea((string) ($rule['response'] ?? '')) . '</textarea>';
        echo '<p class="description">' . esc_html__('Solo texto. Máximo 1000 caracteres.', 'ascent-chatbot') . '</p></td></tr>';
        echo '<tr><th scope="row"><label for="rule_priority">' . esc_html__('Prioridad', 'ascent-chatbot') . '</label></th><td>';
        echo '<input id="rule_priority" name="rule_priority" type="number" min="0" max="1000" value="' . esc_attr((string) ($rule['priority'] ?? 0)) . '">';
        echo '<p class="description">' . esc_html__('Las reglas con mayor número se revisan primero.', 'ascent-chatbot') . '</p></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Estado', 'ascent-chatbot') . '</th><td><label>';
        echo '<input type="checkbox" name="rule_enabled" value="1" ' . checked($editing ? ! empty($rule['enabled']) : true, true, false) . '> ';
        echo esc_html__('Regla activa', 'ascent-chatbot') . '</label></td></tr></tbody></table>';
        submit_button($editing ? __('Actualizar regla', 'ascent-chatbot') : __('Crear regla', 'ascent-chatbot'));
        echo '</form>';
        if ($editing) {
            echo '<p><a href="' . esc_url(add_query_arg(['page' => 'ascent-chatbot-rules'], admin_url('admin.php'))) . '">' . esc_html__('Cancelar edición', 'ascent-chatbot') . '</a></p>';
        }
    }

    private function renderFallbackForm(string $response): void
    {
        echo '<h2>' . esc_html__('Respuesta cuando no hay coincidencia', 'ascent-chatbot') . '</h2>';
        $this->openForm('ascent_chatbot_save_fallback');
        echo '<p><label for="fallback_response">' . esc_html__('Respuesta de respaldo', 'ascent-chatbot') . '</label></p>';
        echo '<textarea id="fallback_response" name="fallback_response" class="large-text" rows="3" maxlength="1000" required>' . esc_textarea($response) . '</textarea>';
        submit_button(__('Guardar respuesta de respaldo', 'ascent-chatbot'));
        echo '</form>';
    }

    private function renderTestForm(array $configuration): void
    {
        echo '<h2>' . esc_html__('Probar una pregunta', 'ascent-chatbot') . '</h2>';
        echo '<p>' . esc_html__('La prueba no guarda la pregunta ni cambia las reglas.', 'ascent-chatbot') . '</p>';
        $message = '';
        if (isset($_POST['ascent_chatbot_test_message'])) {
            check_admin_referer('ascent_chatbot_test_response');
            $message = sanitize_text_field($this->postedText('ascent_chatbot_test_message'));
            $message = function_exists('mb_substr') ? mb_substr($message, 0, 300) : substr($message, 0, 300);
        }
        echo '<form method="post" action="' . esc_url(add_query_arg(['page' => 'ascent-chatbot-rules'], admin_url('admin.php'))) . '">';
        wp_nonce_field('ascent_chatbot_test_response');
        echo '<p><label for="ascent_chatbot_test_message">' . esc_html__('Escribe una pregunta', 'ascent-chatbot') . '</label></p>';
        echo '<input id="ascent_chatbot_test_message" name="ascent_chatbot_test_message" type="text" class="regular-text" maxlength="300" value="' . esc_attr($message) . '" required> ';
        echo '<button type="submit" class="button">' . esc_html__('Probar respuesta', 'ascent-chatbot') . '</button></form>';
        if ($message !== '') {
            $result = (new ChatResponder())->respond($message, $configuration);
            $rule = $result['matched_rule'] !== null ? $this->findRule($configuration['rules'], $result['matched_rule']) : null;
            echo '<div class="notice notice-info inline"><p><strong>';
            if ($rule !== null) {
                echo esc_html(sprintf(__('Regla: %s', 'ascent-chatbot'), $rule['name']));
            } elseif ($result['source'] === 'products') {
                echo esc_html__('Productos encontrados', 'ascent-chatbot');
            } elseif ($result['source'] === 'products_empty') {
                echo esc_html__('Sin productos coincidentes', 'ascent-chatbot');
            } elseif ($result['source'] === 'woocommerce_unavailable') {
                echo esc_html__('WooCommerce no disponible', 'ascent-chatbot');
            } else {
                echo esc_html__('Respuesta de respaldo', 'ascent-chatbot');
            }
            echo '</strong></p><p>' . nl2br(esc_html($result['response'])) . '</p></div>';
            ProductResults::render($result['products']);
        }
    }

    private function parseKeywords(string $input): array
    {
        $parts = preg_split('/[,\r\n]+/u', $input);
        $keywords = [];
        foreach ($parts === false ? [] : $parts as $part) {
            $keyword = sanitize_text_field(trim($part));
            if ($keyword !== '' && ! in_array($keyword, $keywords, true)) {
                if ($this->characterCount($keyword) > 80) {
                    wp_die(esc_html__('Cada palabra o frase clave debe tener hasta 80 caracteres.', 'ascent-chatbot'));
                }
                $keywords[] = $keyword;
            }
        }
        if (count($keywords) > 20) {
            wp_die(esc_html__('Cada regla admite hasta 20 palabras o frases clave.', 'ascent-chatbot'));
        }
        return $keywords;
    }

    private function findRule(array $rules, string $id): ?array
    {
        foreach ($rules as $rule) {
            if (is_array($rule) && ($rule['id'] ?? null) === $id) {
                return $rule;
            }
        }
        return null;
    }

    private function characterCount(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : (int) preg_match_all('/./us', $value);
    }

    private function textField(string $key, string $label, string $value, int $maxLength): void
    {
        echo '<tr><th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="text" class="regular-text" maxlength="' . esc_attr((string) $maxLength) . '" value="' . esc_attr($value) . '" required></td></tr>';
    }

    private function openForm(string $action): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr($action) . '">';
        wp_nonce_field($action);
    }

    private function postedText(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? wp_unslash($value) : '';
    }

    private function requirePermission(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para gestionar reglas.', 'ascent-chatbot'));
        }
    }

    private function redirect(): void
    {
        wp_safe_redirect(add_query_arg(['page' => 'ascent-chatbot-rules', 'saved' => '1'], admin_url('admin.php')));
        exit;
    }
}
