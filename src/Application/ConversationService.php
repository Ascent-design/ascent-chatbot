<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Application;

use Ascent\Chatbot\Domain\Chatbot\MenuNavigator;
use Ascent\Chatbot\Infrastructure\Persistence\MenuStore;
use Ascent\Chatbot\Infrastructure\Persistence\RulesStore;
use Ascent\Chatbot\Infrastructure\WooCommerce\ProductCatalog;

final class ConversationService
{
    public function initialMenu(): ?array
    {
        $menu = (new MenuNavigator())->initial((new MenuStore())->get());
        return $this->publicMenu($menu);
    }

    public function message(string $message, int $categoryId = 0): array
    {
        $result = (new ChatResponder())->respond($message, (new RulesStore())->get(), $categoryId);
        return [
            'response' => $result['response'],
            'products' => $result['products'],
            'menu' => null,
            'category_id' => $result['category_id'],
            'source' => $result['source'],
        ];
    }

    public function choose(string $menuId, string $optionId): ?array
    {
        $selection = (new MenuNavigator())->choose((new MenuStore())->get(), $menuId, $optionId);
        if ($selection === null) {
            return null;
        }
        $response = $selection['response'];
        $products = [];
        $categoryId = 0;
        if ($selection['product_query'] !== '') {
            $catalog = new ProductCatalog();
            if ($catalog->isAvailable()) {
                $products = $catalog->search($selection['product_query']);
                $categoryId = $catalog->detectCategoryId($selection['product_query']);
                $response .= ($response !== '' ? "\n" : '') . ($products !== []
                    ? 'Mira estas opciones:'
                    : 'No encontré productos con esa búsqueda. ¿Probamos con otro nombre o categoría?');
            } else {
                $response .= ($response !== '' ? "\n" : '') . 'Ahora mismo no puedo mostrarte productos. ¿Quieres preguntarme otra cosa?';
            }
        }
        return [
            'response' => $response,
            'products' => $products,
            'menu' => $this->publicMenu($selection['next_menu']),
            'category_id' => $categoryId,
            'source' => 'menu',
        ];
    }

    private function publicMenu(?array $menu): ?array
    {
        if ($menu === null) {
            return null;
        }
        $options = [];
        foreach (is_array($menu['options'] ?? null) ? $menu['options'] : [] as $option) {
            if (is_array($option) && isset($option['id'], $option['label'])) {
                $options[] = [
                    'id' => (string) $option['id'],
                    'label' => (string) $option['label'],
                    'url' => (new MenuDestination())->resolve((string) ($option['destination_url'] ?? '')),
                ];
            }
        }
        return [
            'id' => (string) ($menu['id'] ?? ''),
            'title' => (string) ($menu['title'] ?? ''),
            'prompt' => (string) ($menu['prompt'] ?? ''),
            'options' => $options,
        ];
    }
}
