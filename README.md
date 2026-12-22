# ASCENT Chatbot

Plugin privado de WordPress. La versión 1.1.1 permite transferir la configuración entre sitios y limita las consultas al chat público. Incluye reglas, menús, búsqueda de productos de WooCommerce y enlaces configurables a WhatsApp. Requiere PHP 8.1 o superior. WooCommerce es opcional.

## Instalación local

1. Copia la carpeta `ascent-chatbot` a `wp-content/plugins/` de un sitio WordPress local (por ejemplo, LocalWP).
2. En **Plugins**, activa **ASCENT Chatbot**.
3. Abre **ASCENT Chatbot** en el menú administrativo con un usuario que tenga `manage_options`.
4. Comprueba versión, instalación, disponibilidad de WooCommerce y estado de configuración inicial.
5. Abre **ASCENT Chatbot → Configuración** para editar el nombre, descripción y correo del negocio, y el ajuste general de habilitación.
6. Abre **ASCENT Chatbot → Configuración inicial**. Revisa los datos del negocio, elige color, mensaje y posición, y finaliza el asistente.
7. Abre **ASCENT Chatbot → Apariencia** para cambiar título, mensaje, colores, icono, forma y tamaño del botón, tamaño del icono, animación, mensaje de invitación y posición. La vista previa se actualiza al editar.
8. Abre **ASCENT Chatbot → Reglas y respuestas** para crear, editar, activar o borrar reglas. Cada regla admite hasta 20 palabras o frases clave separadas por líneas o comas. Por ejemplo, `envío gratis, horario de atención` crea dos frases clave. El bot ya saluda automáticamente; evita reglas genéricas como `hola`. Añade una respuesta y una prioridad entre 0 y 1000. La prioridad más alta se evalúa primero; a igual prioridad, gana la regla creada antes. Configura la respuesta de respaldo y usa **Probar una pregunta** para comprobar el resultado sin guardar la pregunta.
9. Abre **ASCENT Chatbot → Menús interactivos** y sigue la guía de la página: crea los menús, elige el principal y añade un botón en él para abrir cada menú secundario. Por ejemplo, «Más opciones» puede abrir «Categorías»; crea allí «Volver al inicio» para regresar. Un botón también puede responder, buscar `ropa` o abrir `/contacto/`. Los enlaces abren en la misma pestaña y no se combinan con otras acciones. Usa **Probar recorrido** antes de visitar la página pública. Cada instalación admite hasta 20 menús y 12 botones por menú.
10. Con WooCommerce activo y productos publicados, abre **ASCENT Chatbot → Buscar productos**. Prueba `camiseta azul`, `ropa`, `ropa negra`, `¿tienes gorras?` o `muéstrame productos`. `ropa` filtra por la categoría correspondiente; `ropa negra` combina categoría y nombre o descripción. Los resultados muestran foto, nombre, precio, disponibilidad y enlace. El probador de **Reglas y respuestas** usa la misma búsqueda cuando no coincide una regla activa.
11. Abre **ASCENT Chatbot → WhatsApp**, escribe el número del negocio con código de país y un mensaje preparado, marca **Mostrar enlaces de WhatsApp en el chat** y guarda. Puedes dejarlo desactivado para ocultar los enlaces. El número debe corresponder a una cuenta de WhatsApp activa. El enlace solo abre WhatsApp; el visitante decide si envía el mensaje.
12. En **Configuración**, marca **Chatbot habilitado**. Abre la página pública del sitio, pulsa el botón de chat y prueba `hola, busco gorras`, `¿cuánto cuesta la camisa?`, `ropa` y después `negra`. El chat conserva la conversación y la categoría al navegar en la misma pestaña durante dos horas. Los botones del menú siguen disponibles después de escribir. **Reiniciar conversación** borra ese contexto. Verifica el botón **Hablar por WhatsApp** y, si aparecen productos, **Consultar por WhatsApp**. Este último prepara un texto con el producto y su enlace.
13. Desactiva y reactiva el plugin para verificar que se conservan `ascent_chatbot_settings`, `ascent_chatbot_business`, `ascent_chatbot_appearance`, `ascent_chatbot_rules`, `ascent_chatbot_menus` y `ascent_chatbot_whatsapp`.
14. En **ASCENT Chatbot → Importar y exportar**, descarga un JSON con los ajustes del sitio. Para llevarlos a otro WordPress, instala allí el plugin, abre la misma página, selecciona el JSON y confirma el reemplazo. La importación valida el archivo antes de cambiar opciones y deja el chat y WhatsApp desactivados. Revisa el número, los enlaces y los textos, vuelve a elegir un icono personalizado si lo usabas y habilita ambos ajustes cuando estés conforme.

El icono puede ser Chat, Estrella, Carrito o una imagen elegida de la biblioteca multimedia de WordPress. La opción guarda el ID de la imagen, no una URL externa. El botón permanece fijo al abrir el panel. El mensaje de invitación es opcional y abre el chat al pulsarlo. La oscilación se detiene con el panel abierto o cuando el visitante prefiere menos movimiento.

La activación crea la opción `ascent_chatbot_settings` con `plugin_version` = `1.1.1`, `setup_completed` = `false` y `chatbot_enabled` = `false`, además de `ascent_chatbot_business`, `ascent_chatbot_appearance`, `ascent_chatbot_rules`, `ascent_chatbot_menus` y `ascent_chatbot_whatsapp`. La integración con WhatsApp comienza desactivada. El asistente marca `setup_completed` como `true` solo al finalizar. En actualizaciones y reactivaciones se conservan los ajustes existentes. La desactivación no borra datos.

Las coincidencias ignoran mayúsculas y tildes y respetan límites de palabras. El motor de respuestas es PHP puro, sin IA ni servicios externos. Las reglas activas tienen prioridad sobre la búsqueda, salvo saludos genéricos dentro de preguntas más largas. La búsqueda usa el almacén de productos y las categorías de WooCommerce y devuelve como máximo cinco productos publicados y visibles en búsquedas. Si no hay coincidencia completa, ofrece opciones relacionadas. Si WooCommerce no está activo, el plugin continúa funcionando. El chat usa el endpoint público `POST /wp-json/ascent-chatbot/v1/message` únicamente cuando está habilitado. El historial se guarda solo en `sessionStorage` del navegador durante la navegación; no se envía al servidor como historial.

Mientras espera una respuesta, el chat muestra tres puntos animados y anuncia «Escribiendo…» a lectores de pantalla. La animación se desactiva si el visitante prefiere movimiento reducido. Los textos personalizados ya guardados se conservan.

El endpoint público admite hasta 30 consultas por visitante y dirección IP en un periodo de 60 segundos mediante transients de WordPress; cuando se supera el límite devuelve HTTP 429. El navegador genera un identificador de sesión para separar visitantes detrás de un proxy; si no está disponible, se limita por IP. No se confía en cabeceras de IP enviadas por el cliente. Esta protección básica no sustituye los controles de tráfico del servidor y un cliente que cambie su identificador puede eludirla. Los archivos de exportación pueden incluir correo y número de contacto del negocio: guárdalos en un lugar privado. La importación admite únicamente JSON del propio plugin de hasta 256 KB; no importa archivos multimedia ni datos de productos.

## Dependencias y autoloading

Desde la raíz del proyecto, ejecuta `composer install --no-dev --optimize-autoloader` si tienes Composer. No hay paquetes externos obligatorios. `composer.json` declara el namespace PSR-4 `Ascent\Chatbot\` para `src/`. El plugin también incluye `autoload.php`, un cargador PSR-4 mínimo que permite instalar el ZIP cuando Composer no esté disponible.

## ZIP instalable

En PowerShell ejecuta `./scripts/build-zip.ps1`. El ZIP se genera en `dist/ascent-chatbot-1.1.1.zip` con una carpeta raíz `ascent-chatbot/`. El script usa Composer para generar `vendor/autoload.php` de producción si está disponible; en cualquier caso incluye `autoload.php`. Solo empaqueta los archivos permitidos del plugin y excluye Git, pruebas y dependencias de desarrollo. Para cambiar la ubicación: `./scripts/build-zip.ps1 -OutputPath C:\ruta\ascent-chatbot.zip`.

En WordPress también puedes instalarlo mediante **Plugins → Añadir nuevo → Subir plugin**. No hay migraciones ni eliminación de datos en esta fase.

Para la primera prueba en Verse, sigue [la guía de instalación y comprobación](docs/verse-test.md).

## Desarrollo con LocalWP

Después de instalar el plugin una vez, actualiza el código en el sitio local sin volver a subir un ZIP:

`./scripts/sync-local.ps1 -TargetPluginPath 'C:\Users\Daniel\Local Sites\ascent-chatbot-test\app\public\wp-content\plugins\ascent-chatbot'`

El script copia el archivo principal, el autoloader, `src/` y `resources/` al plugin instalado. Luego recarga el panel de WordPress. Se usa solo para desarrollo local; Git conserva el código fuente y el ZIP se reserva para una entrega instalable.
