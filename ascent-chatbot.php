<?php
/**
 * Plugin Name: ASCENT Chatbot
 * Description: Chatbot comercial configurable para WordPress.
 * Version: 1.1.1
 * Author: ASCENT
 * Text Domain: ascent-chatbot
 * Requires PHP: 8.1
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('ASCENT_CHATBOT_VERSION', '1.1.1');
define('ASCENT_CHATBOT_FILE', __FILE__);
define('ASCENT_CHATBOT_PATH', plugin_dir_path(__FILE__));
define('ASCENT_CHATBOT_URL', plugin_dir_url(__FILE__));

$composerAutoload = ASCENT_CHATBOT_PATH . 'vendor/autoload.php';
require_once is_file($composerAutoload)
    ? $composerAutoload
    : ASCENT_CHATBOT_PATH . 'autoload.php';

register_activation_hook(ASCENT_CHATBOT_FILE, [Ascent\Chatbot\Core\Activator::class, 'activate']);
register_deactivation_hook(ASCENT_CHATBOT_FILE, [Ascent\Chatbot\Core\Deactivator::class, 'deactivate']);

add_action('plugins_loaded', static function (): void {
    (new Ascent\Chatbot\Core\Plugin())->run();
}, 20);
