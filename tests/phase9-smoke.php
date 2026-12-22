<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
define('ASCENT_CHATBOT_VERSION', '1.0.0');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Application\ConfigurationTransfer;
use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;
use Ascent\Chatbot\Infrastructure\Persistence\WhatsAppStore;
use Ascent\Chatbot\Infrastructure\WordPress\RequestLimiter;

$options = [];
$transients = [];
function get_option(string $key, mixed $default = false): mixed { global $options; return $options[$key] ?? $default; }
function update_option(string $key, mixed $value): bool { global $options; $options[$key] = $value; return true; }
function sanitize_text_field(string $text): string { return trim(strip_tags($text)); }
function sanitize_textarea_field(string $text): string { return trim(strip_tags($text)); }
function is_email(string $email): bool { return filter_var($email, FILTER_VALIDATE_EMAIL) !== false; }
function wp_parse_url(string $url): array|false { return parse_url($url); }
function esc_url_raw(string $url, ?array $protocols = null): string { return $url; }
function wp_salt(string $scheme): string { return 'test-salt'; }
function get_transient(string $key): mixed { global $transients; return $transients[$key] ?? false; }
function set_transient(string $key, mixed $value, int $expiration): bool { global $transients; $transients[$key] = $value; return true; }
function expectSame(mixed $actual, mixed $expected, string $case): void
{
    if ($actual !== $expected) { throw new RuntimeException($case . ': ' . var_export($actual, true)); }
}

$appearance = (new AppearanceStore())->get();
$appearance['button_icon'] = 'custom';
$appearance['button_icon_attachment_id'] = 15;
$options[AppearanceStore::OPTION_NAME] = $appearance;
$options[WhatsAppStore::OPTION_NAME] = ['enabled' => true, 'number' => '51999247629', 'message' => 'Hola'];
$transfer = new ConfigurationTransfer();
$package = $transfer->export();
$package['options']['settings']['chatbot_enabled'] = true;
$package['options']['menus'] = [
    'root_menu_id' => 'main',
    'menus' => [[
        'id' => 'main', 'title' => 'Inicio', 'prompt' => 'Elige una opción',
        'options' => [['id' => 'contact', 'label' => 'Contacto', 'response' => '', 'next_menu_id' => '', 'product_query' => '', 'destination_url' => '/contacto/']],
    ]],
];
$json = json_encode($package, JSON_THROW_ON_ERROR);
$parsed = $transfer->parse($json);
expectSame($parsed['ascent_chatbot_settings']['chatbot_enabled'], false, 'Imported chat stays disabled');
expectSame($parsed['ascent_chatbot_whatsapp']['enabled'], false, 'Imported WhatsApp stays disabled');
expectSame($parsed['ascent_chatbot_appearance']['button_icon'], 'chat', 'Foreign media ID is not reused');
expectSame($parsed['ascent_chatbot_menus']['menus'][0]['options'][0]['destination_url'], '/contacto/', 'Menu imported');
$transfer->apply($parsed);
expectSame(get_option('ascent_chatbot_menus')['root_menu_id'], 'main', 'Menu persisted');

$bad = $package;
$bad['options']['menus']['menus'][0]['options'][0]['destination_url'] = 'javascript:alert(1)';
try {
    $transfer->parse(json_encode($bad, JSON_THROW_ON_ERROR));
    throw new RuntimeException('Unsafe destination accepted');
} catch (InvalidArgumentException) {
}
expectSame(get_option('ascent_chatbot_menus')['root_menu_id'], 'main', 'Failed import did not overwrite settings');

$limiter = new RequestLimiter();
for ($i = 0; $i < 30; $i++) {
    expectSame($limiter->allow('192.0.2.5'), true, 'Allowed request ' . $i);
}
expectSame($limiter->allow('192.0.2.5'), false, 'Thirty-first request blocked');
expectSame($limiter->allow('192.0.2.6'), true, 'Other address remains allowed');
expectSame($limiter->allow('not-an-ip'), false, 'Invalid address blocked');
$key = 'ascent_chatbot_rate_' . hash_hmac('sha256', '192.0.2.5', 'test-salt');
$transients[$key]['reset_at'] = time() - 1;
expectSame($limiter->allow('192.0.2.5'), true, 'Expired window resets the counter');

echo "Phase 9 smoke checks passed\n";
