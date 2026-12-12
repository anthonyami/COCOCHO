# Activar el asistente

COCOCHÓ usa Gemini en la nube. No requiere instalar Ollama ni descargar modelos.

1. Crea una clave en https://aistudio.google.com/apikey para un proyecto con nivel gratuito disponible.
2. Define GEMINI_API_KEY en el entorno del servidor PHP/Apache. No la pegues en el chat ni en JavaScript. Reinicia el servidor para que herede la variable.
3. Habilita cURL en el php.ini correspondiente. Conserva la verificación TLS y configura los certificados CA si hace falta.
4. Inicia sesión como administrador y pulsa Preguntar en el asistente.

`config/ai.php` selecciona Gemini. `GEMINI_MODEL` permite cambiar el modelo predeterminado `gemini-3.1-flash-lite` por otro disponible en tu cuenta.

El nivel gratuito tiene cuotas, disponibilidad y condiciones de uso que debes revisar en Google AI Studio. Al agotarse una cuota el sistema muestra un aviso; no cambia automáticamente a un proveedor de pago.

El asistente envía a Google la pregunta y datos actuales de stock y ventas. No envíes datos personales ni contraseñas en el texto. Solo consulta información; no modifica operaciones.

Documentación del proveedor:

- https://ai.google.dev/api/generate-content
- https://ai.google.dev/gemini-api/docs/pricing
