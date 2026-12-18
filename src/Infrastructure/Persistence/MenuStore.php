<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\Persistence;

final class MenuStore
{
    public const OPTION_NAME = 'ascent_chatbot_menus';

    public function get(): array
    {
        $saved = get_option(self::OPTION_NAME, []);
        $configuration = array_merge(['root_menu_id' => '', 'menus' => []], is_array($saved) ? $saved : []);
        $configuration['menus'] = is_array($configuration['menus']) ? $configuration['menus'] : [];
        return $configuration;
    }

    public function ensureDefaults(): void
    {
        if (get_option(self::OPTION_NAME, null) === null) {
            add_option(self::OPTION_NAME, ['root_menu_id' => '', 'menus' => []], '', false);
        }
    }

    public function findMenu(string $id): ?array
    {
        foreach ($this->get()['menus'] as $menu) {
            if (is_array($menu) && ($menu['id'] ?? null) === $id) {
                return $menu;
            }
        }
        return null;
    }

    public function upsertMenu(array $menu): void
    {
        $configuration = $this->get();
        $found = false;
        foreach ($configuration['menus'] as $index => $existing) {
            if (is_array($existing) && ($existing['id'] ?? null) === $menu['id']) {
                $configuration['menus'][$index] = array_merge($existing, $menu);
                $found = true;
                break;
            }
        }
        if (! $found) {
            $configuration['menus'][] = array_merge(['options' => []], $menu);
            if ($configuration['root_menu_id'] === '') {
                $configuration['root_menu_id'] = $menu['id'];
            }
        }
        update_option(self::OPTION_NAME, $configuration, false);
    }

    public function deleteMenu(string $id): void
    {
        $configuration = $this->get();
        $configuration['menus'] = array_values(array_filter(
            $configuration['menus'],
            static fn ($menu): bool => ! is_array($menu) || ($menu['id'] ?? null) !== $id
        ));
        foreach ($configuration['menus'] as &$menu) {
            if (! is_array($menu)) {
                continue;
            }
            foreach ($menu['options'] as &$option) {
                if (is_array($option) && ($option['next_menu_id'] ?? null) === $id) {
                    $option['next_menu_id'] = '';
                }
            }
            unset($option);
        }
        unset($menu);
        if ($configuration['root_menu_id'] === $id) {
            $first = $configuration['menus'][0] ?? null;
            $configuration['root_menu_id'] = is_array($first) ? (string) ($first['id'] ?? '') : '';
        }
        update_option(self::OPTION_NAME, $configuration, false);
    }

    public function setRoot(string $id): void
    {
        $configuration = $this->get();
        $configuration['root_menu_id'] = $id;
        update_option(self::OPTION_NAME, $configuration, false);
    }

    public function upsertOption(string $menuId, array $option): void
    {
        $configuration = $this->get();
        foreach ($configuration['menus'] as &$menu) {
            if (! is_array($menu) || ($menu['id'] ?? null) !== $menuId) {
                continue;
            }
            $found = false;
            foreach ($menu['options'] as $index => $existing) {
                if (is_array($existing) && ($existing['id'] ?? null) === $option['id']) {
                    $menu['options'][$index] = $option;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $menu['options'][] = $option;
            }
            break;
        }
        unset($menu);
        update_option(self::OPTION_NAME, $configuration, false);
    }

    public function deleteOption(string $menuId, string $optionId): void
    {
        $configuration = $this->get();
        foreach ($configuration['menus'] as &$menu) {
            if (! is_array($menu) || ($menu['id'] ?? null) !== $menuId) {
                continue;
            }
            $menu['options'] = array_values(array_filter(
                $menu['options'],
                static fn ($option): bool => ! is_array($option) || ($option['id'] ?? null) !== $optionId
            ));
            break;
        }
        unset($menu);
        update_option(self::OPTION_NAME, $configuration, false);
    }
}
