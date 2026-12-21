<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Application\MenuDestination;
use Ascent\Chatbot\Infrastructure\WooCommerce\ProductCatalog;
use Ascent\Chatbot\Domain\Chatbot\MenuNavigator;
use Ascent\Chatbot\Infrastructure\Persistence\MenuStore;

final class MenusPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Menús interactivos', 'ascent-chatbot'),
            __('Menús interactivos', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-menus',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        $configuration = (new MenuStore())->get();
        $navigator = new MenuNavigator();
        $selectedId = $this->queryText('menu');
        $selected = $selectedId !== '' ? $this->findMenu($configuration['menus'], $selectedId) : $navigator->initial($configuration);
        $editing = $this->findMenu($configuration['menus'], $this->queryText('edit_menu'));
        echo '<div class="wrap"><h1>' . esc_html__('Menús interactivos', 'ascent-chatbot') . '</h1>';
        if ($this->queryText('saved') === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Cambios guardados.', 'ascent-chatbot') . '</p></div>';
        }
        $this->renderGuide();
        $this->renderMenuList($configuration);
        $this->renderMenuForm($editing);
        if ($selected !== null) {
            $this->renderOptions($selected, $configuration['menus']);
        }
        $this->renderTester($configuration, $navigator);
        echo '</div>';
    }

    private function renderGuide(): void
    {
        echo '<div class="notice notice-info inline"><h2>' . esc_html__('Cómo organizar los menús', 'ascent-chatbot') . '</h2>';
        echo '<p>' . esc_html__('Al abrir el chat se muestra solo el menú principal. Los demás se abren desde botones; no aparecen automáticamente.', 'ascent-chatbot') . '</p>';
        echo '<ol>';
        echo '<li>' . esc_html__('Crea el primer menú con un nombre y un mensaje. Luego crea los demás menús que necesites.', 'ascent-chatbot') . '</li>';
        echo '<li>' . esc_html__('Elige cuál será el menú principal en “Menús guardados”.', 'ascent-chatbot') . '</li>';
        echo '<li>' . esc_html__('En el menú principal, crea un botón como “Más opciones” y selecciona el segundo menú en “Abrir otro menú”.', 'ascent-chatbot') . '</li>';
        echo '<li>' . esc_html__('Si quieres regresar, crea en el segundo menú un botón “Volver al inicio” que abra el principal. Comprueba el recorrido abajo.', 'ascent-chatbot') . '</li>';
        echo '</ol></div>';
    }

    public function saveMenu(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_menu');
        $store = new MenuStore();
        $configuration = $store->get();
        $id = sanitize_text_field($this->postedText('menu_id'));
        if ($id !== '' && $store->findMenu($id) === null) {
            wp_die(esc_html__('Ese menú ya no existe.', 'ascent-chatbot'));
        }
        if ($id === '' && count($configuration['menus']) >= 20) {
            wp_die(esc_html__('Se alcanzó el máximo de 20 menús.', 'ascent-chatbot'));
        }
        $title = sanitize_text_field($this->postedText('menu_title'));
        $prompt = sanitize_textarea_field($this->postedText('menu_prompt'));
        if ($title === '' || $prompt === '' || $this->length($title) > 80 || $this->length($prompt) > 500) {
            wp_die(esc_html__('Escribe un nombre de hasta 80 caracteres y un mensaje de hasta 500.', 'ascent-chatbot'));
        }
        $id = $id !== '' ? $id : wp_generate_uuid4();
        $store->upsertMenu(['id' => $id, 'title' => $title, 'prompt' => $prompt]);
        $this->redirect($id);
    }

    public function deleteMenu(): void
    {
        $this->requirePermission();
        $id = sanitize_text_field($this->postedText('menu_id'));
        check_admin_referer('ascent_chatbot_delete_menu_' . $id);
        $store = new MenuStore();
        if ($id === '' || $store->findMenu($id) === null) {
            wp_die(esc_html__('Ese menú ya no existe.', 'ascent-chatbot'));
        }
        foreach ($store->get()['menus'] as $menu) {
            foreach (is_array($menu['options'] ?? null) ? $menu['options'] : [] as $option) {
                if (is_array($option) && ($option['next_menu_id'] ?? null) === $id) {
                    wp_die(esc_html__('Antes de borrar este menú, cambia los botones de otros menús que lo abren.', 'ascent-chatbot'));
                }
            }
        }
        $store->deleteMenu($id);
        $this->redirect();
    }

    public function saveRoot(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_root_menu');
        $id = sanitize_text_field($this->postedText('root_menu_id'));
        $store = new MenuStore();
        if ($store->findMenu($id) === null) {
            wp_die(esc_html__('Elige un menú principal válido.', 'ascent-chatbot'));
        }
        $store->setRoot($id);
        $this->redirect($id);
    }

    public function saveOption(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_menu_option');
        $store = new MenuStore();
        $menuId = sanitize_text_field($this->postedText('menu_id'));
        $optionId = sanitize_text_field($this->postedText('option_id'));
        $menu = $store->findMenu($menuId);
        if ($menu === null) {
            wp_die(esc_html__('El menú ya no existe.', 'ascent-chatbot'));
        }
        $options = is_array($menu['options'] ?? null) ? $menu['options'] : [];
        if ($optionId !== '' && $this->findOption($options, $optionId) === null) {
            wp_die(esc_html__('El botón ya no existe.', 'ascent-chatbot'));
        }
        if ($optionId === '' && count($options) >= 12) {
            wp_die(esc_html__('Cada menú admite hasta 12 botones.', 'ascent-chatbot'));
        }
        $label = sanitize_text_field($this->postedText('option_label'));
        $response = sanitize_textarea_field($this->postedText('option_response'));
        $nextId = sanitize_text_field($this->postedText('next_menu_id'));
        $productQuery = sanitize_text_field($this->postedText('product_query'));
        $postedDestination = $this->postedText('destination_url');
        $destination = (new MenuDestination())->normalize($postedDestination);
        if ($postedDestination !== '' && $destination === '') {
            wp_die(esc_html__('Escribe una ruta como /contacto/ o una URL http/https válida.', 'ascent-chatbot'));
        }
        if ($label === '' || $this->length($label) > 60 || $this->length($response) > 1000 || $this->length($productQuery) > 120
            || ($response === '' && $nextId === '' && $productQuery === '' && $destination === '')) {
            wp_die(esc_html__('Escribe el texto del botón y elige una acción.', 'ascent-chatbot'));
        }
        if ($destination !== '' && ($response !== '' || $nextId !== '' || $productQuery !== '')) {
            wp_die(esc_html__('Un botón que lleva a una página no puede combinarse con otras acciones.', 'ascent-chatbot'));
        }
        if ($nextId !== '' && $store->findMenu($nextId) === null) {
            wp_die(esc_html__('El menú de destino ya no existe.', 'ascent-chatbot'));
        }
        $store->upsertOption($menuId, [
            'id' => $optionId !== '' ? $optionId : wp_generate_uuid4(),
            'label' => $label,
            'response' => $response,
            'next_menu_id' => $nextId,
            'product_query' => $productQuery,
            'destination_url' => $destination,
        ]);
        $this->redirect($menuId);
    }

    public function deleteOption(): void
    {
        $this->requirePermission();
        $menuId = sanitize_text_field($this->postedText('menu_id'));
        $optionId = sanitize_text_field($this->postedText('option_id'));
        check_admin_referer('ascent_chatbot_delete_menu_option_' . $menuId . '_' . $optionId);
        $store = new MenuStore();
        $menu = $store->findMenu($menuId);
        if ($menu === null || $this->findOption($menu['options'], $optionId) === null) {
            wp_die(esc_html__('El botón ya no existe.', 'ascent-chatbot'));
        }
        $store->deleteOption($menuId, $optionId);
        $this->redirect($menuId);
    }

    private function renderMenuList(array $configuration): void
    {
        echo '<h2>' . esc_html__('Menús guardados', 'ascent-chatbot') . '</h2>';
        if ($configuration['menus'] === []) {
            echo '<p>' . esc_html__('Aún no hay menús. Crea el primero abajo.', 'ascent-chatbot') . '</p>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Menú', 'ascent-chatbot') . '</th><th>' . esc_html__('Botones', 'ascent-chatbot') . '</th><th>' . esc_html__('Acciones', 'ascent-chatbot') . '</th></tr></thead><tbody>';
        foreach ($configuration['menus'] as $menu) {
            if (! is_array($menu)) {
                continue;
            }
            $id = (string) ($menu['id'] ?? '');
            echo '<tr><td><strong>' . esc_html((string) ($menu['title'] ?? '')) . '</strong>';
            if ($id === $configuration['root_menu_id']) {
                echo ' — ' . esc_html__('Principal', 'ascent-chatbot');
            }
            echo '</td><td>' . esc_html((string) count($menu['options'] ?? [])) . '</td><td>';
            echo '<a href="' . esc_url($this->pageUrl(['menu' => $id])) . '">' . esc_html__('Ver botones', 'ascent-chatbot') . '</a> | ';
            echo '<a href="' . esc_url($this->pageUrl(['menu' => $id, 'edit_menu' => $id])) . '">' . esc_html__('Editar', 'ascent-chatbot') . '</a> ';
            $this->openForm('ascent_chatbot_delete_menu', 'ascent_chatbot_delete_menu_' . $id, true);
            $this->hidden('menu_id', $id);
            echo '<button type="submit" class="button-link-delete">' . esc_html__('Borrar', 'ascent-chatbot') . '</button></form></td></tr>';
        }
        echo '</tbody></table>';
        $this->openForm('ascent_chatbot_save_root_menu', 'ascent_chatbot_save_root_menu');
        echo '<p><label for="root_menu_id">' . esc_html__('Menú principal:', 'ascent-chatbot') . ' </label>';
        $this->menuSelect('root_menu_id', (string) $configuration['root_menu_id'], $configuration['menus'], false);
        echo ' <button type="submit" class="button">' . esc_html__('Guardar menú principal', 'ascent-chatbot') . '</button></p>';
        echo '<p class="description">' . esc_html__('Este será el primer menú que vea el visitante al abrir el chat. Para mostrar otro, añade un botón que lo abra.', 'ascent-chatbot') . '</p></form>';
    }

    private function renderMenuForm(?array $menu): void
    {
        echo '<h2>' . ($menu === null ? esc_html__('Nuevo menú', 'ascent-chatbot') : esc_html__('Editar menú', 'ascent-chatbot')) . '</h2>';
        $this->openForm('ascent_chatbot_save_menu', 'ascent_chatbot_save_menu');
        $this->hidden('menu_id', (string) ($menu['id'] ?? ''));
        echo '<table class="form-table" role="presentation"><tbody>';
        $this->textField('menu_title', __('Nombre del menú', 'ascent-chatbot'), (string) ($menu['title'] ?? ''), 80, true, __('Ejemplo: Inicio o Categorías. Te ayuda a identificar el menú en este panel.', 'ascent-chatbot'));
        echo '<tr><th scope="row"><label for="menu_prompt">' . esc_html__('Mensaje del menú', 'ascent-chatbot') . '</label></th><td>';
        echo '<textarea id="menu_prompt" name="menu_prompt" class="large-text" rows="3" maxlength="500" required>' . esc_textarea((string) ($menu['prompt'] ?? '')) . '</textarea>';
        echo '<p class="description">' . esc_html__('Este texto aparece en el chat cuando se abre el menú. Ejemplo: ¿Qué te gustaría ver? Elige una opción.', 'ascent-chatbot') . '</p></td></tr></tbody></table>';
        submit_button($menu === null ? __('Crear menú', 'ascent-chatbot') : __('Actualizar menú', 'ascent-chatbot'));
        echo '</form>';
        if ($menu !== null) {
            echo '<p><a href="' . esc_url($this->pageUrl(['menu' => $menu['id']])) . '">' . esc_html__('Cancelar edición', 'ascent-chatbot') . '</a></p>';
        }
    }

    private function renderOptions(array $menu, array $menus): void
    {
        $menuId = (string) $menu['id'];
        $options = is_array($menu['options'] ?? null) ? $menu['options'] : [];
        echo '<hr><h2>' . esc_html(sprintf(__('Botones de %s', 'ascent-chatbot'), $menu['title'])) . '</h2>';
        if ($options === []) {
            echo '<p>' . esc_html__('Este menú todavía no tiene botones.', 'ascent-chatbot') . '</p>';
        } else {
            echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Botón', 'ascent-chatbot') . '</th><th>' . esc_html__('Respuesta', 'ascent-chatbot') . '</th><th>' . esc_html__('Busca productos', 'ascent-chatbot') . '</th><th>' . esc_html__('Abre', 'ascent-chatbot') . '</th><th>' . esc_html__('Página', 'ascent-chatbot') . '</th><th>' . esc_html__('Acciones', 'ascent-chatbot') . '</th></tr></thead><tbody>';
            foreach ($options as $option) {
                if (! is_array($option)) {
                    continue;
                }
                $optionId = (string) ($option['id'] ?? '');
                $next = $this->findMenu($menus, (string) ($option['next_menu_id'] ?? ''));
                echo '<tr><td>' . esc_html((string) ($option['label'] ?? '')) . '</td><td>' . esc_html((string) ($option['response'] ?? '')) . '</td><td>' . esc_html((string) ($option['product_query'] ?? '')) . '</td><td>' . esc_html($next['title'] ?? '—') . '</td><td>' . esc_html((string) ($option['destination_url'] ?? '')) . '</td><td>';
                echo '<a href="' . esc_url($this->pageUrl(['menu' => $menuId, 'edit_option' => $optionId])) . '">' . esc_html__('Editar', 'ascent-chatbot') . '</a> ';
                $this->openForm('ascent_chatbot_delete_menu_option', 'ascent_chatbot_delete_menu_option_' . $menuId . '_' . $optionId, true);
                $this->hidden('menu_id', $menuId);
                $this->hidden('option_id', $optionId);
                echo '<button type="submit" class="button-link-delete">' . esc_html__('Borrar', 'ascent-chatbot') . '</button></form></td></tr>';
            }
            echo '</tbody></table>';
        }
        $option = $this->findOption($options, $this->queryText('edit_option'));
        echo '<h3>' . ($option === null ? esc_html__('Nuevo botón', 'ascent-chatbot') : esc_html__('Editar botón', 'ascent-chatbot')) . '</h3>';
        echo '<div class="notice notice-info inline"><p><strong>' . esc_html__('Pasos para configurar un botón', 'ascent-chatbot') . '</strong></p><ol>';
        echo '<li>' . esc_html__('Escribe lo que verá el visitante en “Texto del botón”.', 'ascent-chatbot') . '</li>';
        echo '<li>' . esc_html__('Elige qué hará: escribe una Respuesta, indica qué productos buscar, selecciona otro menú o añade una página.', 'ascent-chatbot') . '</li>';
        echo '<li>' . esc_html__('Puedes combinar Respuesta con búsqueda de productos o con otro menú. Si añades una página, deja vacías las otras acciones.', 'ascent-chatbot') . '</li>';
        echo '<li>' . esc_html__('Guarda el botón y pruébalo en “Probar recorrido” o en la página pública.', 'ascent-chatbot') . '</li>';
        echo '</ol><p>' . esc_html__('Ejemplos: “Ver ropa” + Buscar productos: ropa; “Más opciones” + Abrir otro menú: Categorías; “Contacto” + Abrir página: /contacto/.', 'ascent-chatbot') . '</p></div>';
        $this->openForm('ascent_chatbot_save_menu_option', 'ascent_chatbot_save_menu_option');
        $this->hidden('menu_id', $menuId);
        $this->hidden('option_id', (string) ($option['id'] ?? ''));
        echo '<table class="form-table" role="presentation"><tbody>';
        $this->textField('option_label', __('Texto del botón', 'ascent-chatbot'), (string) ($option['label'] ?? ''), 60, true, __('Ejemplos: Ver ropa, Más opciones o Contacto. Este texto aparece en el chat.', 'ascent-chatbot'));
        echo '<tr><th scope="row"><label for="option_response">' . esc_html__('Respuesta', 'ascent-chatbot') . '</label></th><td>';
        echo '<textarea id="option_response" name="option_response" class="large-text" rows="3" maxlength="1000">' . esc_textarea((string) ($option['response'] ?? '')) . '</textarea>';
        echo '<p class="description">' . esc_html__('Mensaje que enviará el chat al pulsar. Puede acompañar a una búsqueda o abrir otro menú. Si el botón lleva a una página, déjalo vacío.', 'ascent-chatbot') . '</p></td></tr>';
        $this->textField('product_query', __('Buscar productos', 'ascent-chatbot'), (string) ($option['product_query'] ?? ''), 120, false, __('Escribe el nombre o categoría que se buscará en WooCommerce. Ejemplo: ropa. Déjalo vacío si no buscas productos.', 'ascent-chatbot'));
        echo '<tr><th scope="row"><label for="next_menu_id">' . esc_html__('Abrir otro menú', 'ascent-chatbot') . '</label></th><td>';
        $this->menuSelect('next_menu_id', (string) ($option['next_menu_id'] ?? ''), $menus, true);
        echo '<p class="description">' . esc_html__('Al pulsar se mostrarán los botones del menú elegido. Para regresar, crea allí otro botón que abra el menú principal. Deja “Ninguno” si este botón no debe abrir otro menú.', 'ascent-chatbot') . '</p></td></tr>';
        $this->textField('destination_url', __('Abrir página o enlace', 'ascent-chatbot'), (string) ($option['destination_url'] ?? ''), 500, false, __('Ejemplo: /contacto/ usa el dominio de este WordPress; también puedes pegar una URL https://. El enlace se abre en la misma pestaña. Deja vacías Respuesta, Buscar productos y Abrir otro menú.', 'ascent-chatbot'));
        echo '</tbody></table>';
        submit_button($option === null ? __('Crear botón', 'ascent-chatbot') : __('Actualizar botón', 'ascent-chatbot'));
        echo '</form>';
        if ($option !== null) {
            echo '<p><a href="' . esc_url($this->pageUrl(['menu' => $menuId])) . '">' . esc_html__('Cancelar edición', 'ascent-chatbot') . '</a></p>';
        }
    }

    private function renderTester(array $configuration, MenuNavigator $navigator): void
    {
        echo '<hr><h2>' . esc_html__('Probar recorrido', 'ascent-chatbot') . '</h2>';
        echo '<p>' . esc_html__('Pulsa los botones para comprobar el recorrido desde el menú principal. Esta prueba no guarda la conversación; los enlaces muestran su destino sin sacarte del panel.', 'ascent-chatbot') . '</p>';
        $menu = $navigator->initial($configuration);
        if ($menu === null) {
            echo '<p>' . esc_html__('Crea un menú para empezar.', 'ascent-chatbot') . '</p>';
            return;
        }
        $response = '';
        $products = [];
        $destinationUrl = '';
        if (isset($_POST['ascent_chatbot_test_option'])) {
            check_admin_referer('ascent_chatbot_test_menu');
            $result = $navigator->choose(
                $configuration,
                sanitize_text_field($this->postedText('ascent_chatbot_test_menu')),
                sanitize_text_field($this->postedText('ascent_chatbot_test_option'))
            );
            if ($result === null) {
                wp_die(esc_html__('Esa opción ya no existe.', 'ascent-chatbot'));
            }
            $response = $result['response'];
            $destinationUrl = (new MenuDestination())->resolve($result['destination_url']);
            if ($result['product_query'] !== '') {
                $catalog = new ProductCatalog();
                $products = $catalog->search($result['product_query']);
                $response .= ($response !== '' ? "\n" : '') . ($catalog->isAvailable()
                    ? ($products !== [] ? __('Mira estas opciones:', 'ascent-chatbot') : __('No encontré productos con esa búsqueda. ¿Probamos con otro nombre o categoría?', 'ascent-chatbot'))
                    : __('WooCommerce no está activo.', 'ascent-chatbot'));
            }
            $menu = $result['next_menu'];
        }
        if ($response !== '') {
            echo '<div class="notice notice-info inline"><p>' . nl2br(esc_html($response)) . '</p></div>';
        }
        ProductResults::render($products);
        if ($destinationUrl !== '') {
            echo '<p>' . esc_html__('Este botón lleva a:', 'ascent-chatbot') . ' <a href="' . esc_url($destinationUrl) . '" target="_blank" rel="noopener noreferrer">' . esc_html($destinationUrl) . '</a></p>';
        }
        if ($menu !== null) {
            echo '<h3>' . esc_html((string) $menu['title']) . '</h3><p>' . nl2br(esc_html((string) $menu['prompt'])) . '</p>';
            $options = is_array($menu['options'] ?? null) ? $menu['options'] : [];
            if ($options === []) {
                echo '<p>' . esc_html__('Este menú no tiene botones todavía.', 'ascent-chatbot') . '</p>';
            } else {
                $this->openForm('', 'ascent_chatbot_test_menu', false, $this->pageUrl());
                $this->hidden('ascent_chatbot_test_menu', (string) $menu['id']);
                foreach ($options as $option) {
                    if (is_array($option)) {
                        echo '<button type="submit" class="button" name="ascent_chatbot_test_option" value="' . esc_attr((string) $option['id']) . '">' . esc_html((string) $option['label']) . '</button> ';
                    }
                }
                echo '</form>';
            }
        } else {
            echo '<p>' . esc_html__('Fin del recorrido.', 'ascent-chatbot') . '</p>';
        }
        echo '<p><a href="' . esc_url($this->pageUrl()) . '">' . esc_html__('Reiniciar prueba', 'ascent-chatbot') . '</a></p>';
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

    private function findOption(array $options, string $id): ?array
    {
        foreach ($options as $option) {
            if (is_array($option) && ($option['id'] ?? null) === $id) {
                return $option;
            }
        }
        return null;
    }

    private function menuSelect(string $name, string $selectedId, array $menus, bool $allowEmpty): void
    {
        echo '<select id="' . esc_attr($name) . '" name="' . esc_attr($name) . '">';
        if ($allowEmpty) {
            echo '<option value="">' . esc_html__('Ninguno', 'ascent-chatbot') . '</option>';
        }
        foreach ($menus as $menu) {
            if (is_array($menu)) {
                echo '<option value="' . esc_attr((string) $menu['id']) . '"' . selected($selectedId, $menu['id'], false) . '>' . esc_html((string) $menu['title']) . '</option>';
            }
        }
        echo '</select>';
    }

    private function textField(string $name, string $label, string $value, int $maxLength, bool $required = true, string $description = ''): void
    {
        echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" type="text" class="regular-text" maxlength="' . esc_attr((string) $maxLength) . '" value="' . esc_attr($value) . '"' . ($required ? ' required' : '') . ($description !== '' ? ' aria-describedby="' . esc_attr($name . '_help') . '"' : '') . '>';
        if ($description !== '') {
            echo '<p id="' . esc_attr($name . '_help') . '" class="description">' . esc_html($description) . '</p>';
        }
        echo '</td></tr>';
    }

    private function openForm(string $action, string $nonceAction, bool $inline = false, ?string $url = null): void
    {
        echo '<form method="post" action="' . esc_url($url ?? admin_url('admin-post.php')) . '"' . ($inline ? ' style="display:inline"' : '') . '>';
        if ($action !== '') {
            $this->hidden('action', $action);
        }
        wp_nonce_field($nonceAction);
    }

    private function hidden(string $name, string $value): void
    {
        echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
    }

    private function postedText(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? wp_unslash($value) : '';
    }

    private function queryText(string $name): string
    {
        $value = $_GET[$name] ?? '';
        return is_string($value) ? sanitize_text_field(wp_unslash($value)) : '';
    }

    private function pageUrl(array $query = []): string
    {
        return add_query_arg(array_merge(['page' => 'ascent-chatbot-menus'], $query), admin_url('admin.php'));
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : (int) preg_match_all('/./us', $value);
    }

    private function redirect(string $menuId = ''): void
    {
        $query = ['saved' => '1'];
        if ($menuId !== '') {
            $query['menu'] = $menuId;
        }
        wp_safe_redirect($this->pageUrl($query));
        exit;
    }

    private function requirePermission(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para gestionar menús.', 'ascent-chatbot'));
        }
    }
}
