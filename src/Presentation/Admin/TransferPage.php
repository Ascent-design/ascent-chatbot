<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Application\ConfigurationTransfer;

final class TransferPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Importar y exportar', 'ascent-chatbot'),
            __('Importar y exportar', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-transfer',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        echo '<div class="wrap"><h1>' . esc_html__('Importar y exportar configuración', 'ascent-chatbot') . '</h1>';
        if (isset($_GET['imported']) && $_GET['imported'] === '1') {
            echo '<div class="notice notice-success"><p>' . esc_html__('Configuración importada. Revisa los enlaces, el número de WhatsApp y la apariencia antes de activar el chat.', 'ascent-chatbot') . '</p></div>';
        }
        echo '<p>' . esc_html__('El archivo incluye datos del negocio, apariencia, reglas, menús y WhatsApp. Guárdalo en un lugar privado.', 'ascent-chatbot') . '</p>';
        echo '<h2>' . esc_html__('Exportar', 'ascent-chatbot') . '</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="ascent_chatbot_export">';
        wp_nonce_field('ascent_chatbot_export');
        submit_button(__('Descargar configuración JSON', 'ascent-chatbot'), 'secondary');
        echo '</form>';
        echo '<h2>' . esc_html__('Importar', 'ascent-chatbot') . '</h2>';
        echo '<p>' . esc_html__('Reemplaza los ajustes actuales. Después de importar, el chat y WhatsApp quedan desactivados. Los iconos personalizados deben elegirse de nuevo porque los archivos multimedia no viajan en el JSON.', 'ascent-chatbot') . '</p>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="ascent_chatbot_import">';
        wp_nonce_field('ascent_chatbot_import');
        echo '<p><label for="ascent_chatbot_file">' . esc_html__('Archivo JSON de ASCENT Chatbot', 'ascent-chatbot') . '</label></p>';
        echo '<input id="ascent_chatbot_file" type="file" name="ascent_chatbot_file" accept=".json,application/json" required>';
        echo '<p><label><input type="checkbox" name="confirm_replace" value="1" required> ' . esc_html__('Entiendo que se reemplazarán los ajustes actuales.', 'ascent-chatbot') . '</label></p>';
        submit_button(__('Importar configuración', 'ascent-chatbot'));
        echo '</form></div>';
    }

    public function export(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_export');
        $json = wp_json_encode((new ConfigurationTransfer())->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($json)) {
            wp_die(esc_html__('No se pudo crear el archivo de configuración.', 'ascent-chatbot'));
        }
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="ascent-chatbot-config.json"');
        header('X-Content-Type-Options: nosniff');
        echo $json;
        exit;
    }

    public function import(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_import');
        if (($_POST['confirm_replace'] ?? null) !== '1') {
            wp_die(esc_html__('Confirma que deseas reemplazar la configuración.', 'ascent-chatbot'));
        }
        $file = $_FILES['ascent_chatbot_file'] ?? null;
        if (! is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK || ! is_int($file['size'] ?? null)
            || $file['size'] > 262144 || $file['size'] < 1 || ! is_string($file['tmp_name'] ?? null)
            || ! is_uploaded_file($file['tmp_name'])) {
            wp_die(esc_html__('Sube un archivo JSON válido de hasta 256 KB.', 'ascent-chatbot'));
        }
        $json = file_get_contents($file['tmp_name']);
        if (! is_string($json)) {
            wp_die(esc_html__('No se pudo leer el archivo.', 'ascent-chatbot'));
        }
        $transfer = new ConfigurationTransfer();
        try {
            $options = $transfer->parse($json);
        } catch (\InvalidArgumentException $exception) {
            wp_die(esc_html($exception->getMessage()));
        }
        $transfer->apply($options);
        wp_safe_redirect(add_query_arg(['page' => 'ascent-chatbot-transfer', 'imported' => '1'], admin_url('admin.php')));
        exit;
    }

    private function requirePermission(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para transferir la configuración.', 'ascent-chatbot'));
        }
    }
}
