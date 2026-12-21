<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Domain\Chatbot;

final class MenuNavigator
{
    public function initial(array $configuration): ?array
    {
        $menus = is_array($configuration['menus'] ?? null) ? $configuration['menus'] : [];
        $rootId = (string) ($configuration['root_menu_id'] ?? '');
        return $this->findMenu($menus, $rootId) ?? $this->firstMenu($menus);
    }

    /** @return array{response: string, next_menu: ?array, product_query: string, destination_url: string}|null */
    public function choose(array $configuration, string $menuId, string $optionId): ?array
    {
        $menus = is_array($configuration['menus'] ?? null) ? $configuration['menus'] : [];
        $menu = $this->findMenu($menus, $menuId);
        if ($menu === null) {
            return null;
        }
        foreach (is_array($menu['options'] ?? null) ? $menu['options'] : [] as $option) {
            if (is_array($option) && ($option['id'] ?? null) === $optionId) {
                $nextId = (string) ($option['next_menu_id'] ?? '');
                return [
                    'response' => (string) ($option['response'] ?? ''),
                    'next_menu' => $nextId !== '' ? $this->findMenu($menus, $nextId) : null,
                    'product_query' => (string) ($option['product_query'] ?? ''),
                    'destination_url' => (string) ($option['destination_url'] ?? ''),
                ];
            }
        }
        return null;
    }

    private function findMenu(array $menus, string $id): ?array
    {
        foreach ($menus as $menu) {
            if (is_array($menu) && ($menu['id'] ?? null) === $id) {
                return $menu;
            }
        }
        return null;
    }

    private function firstMenu(array $menus): ?array
    {
        foreach ($menus as $menu) {
            if (is_array($menu)) {
                return $menu;
            }
        }
        return null;
    }
}
