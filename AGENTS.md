# ASCENT Chatbot: convenciones del repositorio

- Código fuente único y reutilizable; no incluir datos de clientes en el plugin.
- PHP 8.1+, WordPress Plugin API y Options API. Namespace raíz `Ascent\Chatbot`, PSR-4 en `src/` y nombres de código en inglés.
- Arquitectura modular por capas: `Core`, `Domain`, `Application`, `Infrastructure` y `Presentation`. Crear cada módulo solo cuando la fase autorizada lo necesite. Evitar abstracciones vacías.
- Prefijar opciones, hooks y handles con `ascent_chatbot`. Validar capacidades en administración; sanitizar entradas y escapar salidas.
- WooCommerce es opcional. Desactivación y actualización conservan la configuración. No borrar datos sin una decisión explícita.
- No usar IA, backend externo, base de datos externa, frameworks frontend, historial ni automatización de WhatsApp en V1. No instalar en producción automáticamente.
- Antes de cada fase, inspeccionar el repositorio; implementar solo la fase solicitada, verificarla y detenerse.
