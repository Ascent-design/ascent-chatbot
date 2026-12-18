# ASCENT Chatbot

Plugin privado de WordPress. La versión 0.1.0 corresponde únicamente a la fase 1: inicialización, ciclo de vida y página administrativa de estado. Requiere PHP 8.1 o superior. WooCommerce es opcional.

## Instalación local

1. Copia la carpeta `ascent-chatbot` a `wp-content/plugins/` de un sitio WordPress local (por ejemplo, LocalWP).
2. En **Plugins**, activa **ASCENT Chatbot**.
3. Abre **ASCENT Chatbot** en el menú administrativo con un usuario que tenga `manage_options`.
4. Comprueba versión, instalación, disponibilidad de WooCommerce y estado de configuración inicial.
5. Desactiva y reactiva el plugin para verificar que se conserva la opción `ascent_chatbot_settings`.

La activación crea la opción `ascent_chatbot_settings` con `plugin_version` = `0.1.0`, `setup_completed` = `false` y `chatbot_enabled` = `false`. En reactivaciones se agregan claves faltantes sin reemplazar valores existentes. La desactivación no borra ajustes.

## Dependencias y autoloading

Desde la raíz del proyecto, ejecuta `composer install --no-dev --optimize-autoloader` si tienes Composer. No hay paquetes externos obligatorios. `composer.json` declara el namespace PSR-4 `Ascent\Chatbot\` para `src/`. El plugin también incluye `autoload.php`, un cargador PSR-4 mínimo que permite instalar el ZIP cuando Composer no esté disponible.

## ZIP instalable

En PowerShell ejecuta `./scripts/build-zip.ps1`. El ZIP se genera en `dist/ascent-chatbot-0.1.0.zip` con una carpeta raíz `ascent-chatbot/`. El script usa Composer para generar `vendor/autoload.php` de producción si está disponible; en cualquier caso incluye `autoload.php`. Solo empaqueta los archivos permitidos del plugin y excluye Git, pruebas y dependencias de desarrollo. Para cambiar la ubicación: `./scripts/build-zip.ps1 -OutputPath C:\ruta\ascent-chatbot.zip`.

En WordPress también puedes instalarlo mediante **Plugins → Añadir nuevo → Subir plugin**. No hay migraciones ni eliminación de datos en esta fase.
