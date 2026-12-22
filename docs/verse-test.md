# Prueba de ASCENT Chatbot en Verse

La versión preparada es `1.0.0`. Antes de empezar, haz una copia de seguridad del sitio y comprueba que puedes entrar a WordPress como administrador. El plugin se instala inicialmente con el chat desactivado.

1. En WordPress de Verse, abre **Plugins → Añadir nuevo → Subir plugin**. Selecciona `ascent-chatbot-1.0.0.zip`, instala y activa.
2. Abre **ASCENT Chatbot** y comprueba que la versión sea `1.0.0` y que WooCommerce figure disponible. La ausencia de WooCommerce no impide activar el plugin, pero la búsqueda de productos lo necesita.
3. Decide si crearás la configuración de Verse desde cero o usarás **ASCENT Chatbot → Importar y exportar**. El JSON de LocalWP contiene textos y menús de prueba; revisa cada campo si decides importarlo. La importación reemplaza los ajustes del plugin y deja el chat y WhatsApp desactivados. No transfiere productos, imágenes ni medios.
4. Revisa **Configuración**, **Apariencia**, **Reglas y respuestas**, **Menús interactivos** y **WhatsApp**. Cambia nombres de prueba, textos, enlaces locales, correo y teléfono. Si se usaba un icono propio, vuelve a elegirlo de la biblioteca de medios de Verse.
5. Comprueba en **Buscar productos** consultas con nombres y categorías reales de Verse. Deben aparecer solo productos publicados y visibles en búsquedas.
6. En **Configuración**, activa el chatbot. En **WhatsApp**, habilita los enlaces cuando hayas comprobado el número. Abre una página pública en computadora y móvil; prueba saludo, regla, menú, enlace a contacto, producto y reinicio.
7. Pulsa **Hablar por WhatsApp** y **Consultar por WhatsApp** en un producto. Verifica el destinatario y el mensaje preparado; no hace falta enviarlo.
8. Si algo falla, desactiva ASCENT Chatbot desde **Plugins**. Los ajustes se conservan para corregirlos y reactivar después.

La API pública del chat limita cada dirección IP a 30 consultas en 60 segundos. Los ajustes administrativos exigen permisos de administrador y nonces. El plugin no guarda conversaciones ni envía mensajes por WhatsApp automáticamente.
