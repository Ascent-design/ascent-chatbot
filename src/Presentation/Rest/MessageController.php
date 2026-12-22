<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Rest;

use Ascent\Chatbot\Application\ConversationService;
use Ascent\Chatbot\Infrastructure\Persistence\SettingsStore;
use Ascent\Chatbot\Infrastructure\WordPress\RequestLimiter;

final class MessageController
{
    public function register(): void
    {
        register_rest_route('ascent-chatbot/v1', '/message', [
            'methods' => 'POST',
            'callback' => [$this, 'handle'],
            'permission_callback' => [$this, 'isEnabled'],
        ]);
    }

    public function isEnabled(): bool
    {
        return ! empty((new SettingsStore())->settings()['chatbot_enabled']);
    }

    public function handle(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $input = $request->get_json_params();
        if (! is_array($input)) {
            return $this->invalidRequest();
        }
        $visitorId = $input['visitor_id'] ?? '';
        if (! is_string($visitorId) || ($visitorId !== '' && ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $visitorId))) {
            return $this->invalidRequest();
        }
        $address = $_SERVER['REMOTE_ADDR'] ?? '';
        if (! (new RequestLimiter())->allow(is_string($address) ? $address : '', $visitorId)) {
            return new \WP_Error('ascent_chatbot_rate_limited', __('Espera un momento antes de volver a escribir.', 'ascent-chatbot'), ['status' => 429]);
        }
        $service = new ConversationService();
        if (isset($input['menu_id']) || isset($input['option_id'])) {
            if (! is_string($input['menu_id'] ?? null) || ! is_string($input['option_id'] ?? null)
                || strlen($input['menu_id']) > 100 || strlen($input['option_id']) > 100
                || $input['menu_id'] === '' || $input['option_id'] === '' || isset($input['message'])) {
                return $this->invalidRequest();
            }
            $result = $service->choose(sanitize_text_field($input['menu_id']), sanitize_text_field($input['option_id']));
            if ($result === null) {
                return $this->invalidRequest();
            }
        } else {
            if (! is_string($input['message'] ?? null) || trim($input['message']) === ''
                || strlen($input['message']) > 1200) {
                return $this->invalidRequest();
            }
            $message = sanitize_text_field($input['message']);
            $length = function_exists('mb_strlen') ? mb_strlen($message, 'UTF-8') : strlen($message);
            if ($length > 300) {
                return $this->invalidRequest();
            }
            $categoryId = filter_var($input['category_id'] ?? 0, FILTER_VALIDATE_INT);
            $result = $service->message($message, $categoryId === false ? 0 : max(0, $categoryId));
        }
        $response = rest_ensure_response($result);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }

    private function invalidRequest(): \WP_Error
    {
        return new \WP_Error('ascent_chatbot_invalid_message', __('La consulta no es válida.', 'ascent-chatbot'), ['status' => 400]);
    }
}
