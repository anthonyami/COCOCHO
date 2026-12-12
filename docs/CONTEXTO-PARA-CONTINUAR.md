# Traspaso del proyecto COCOCHÓ

## Objetivo
Sistema administrativo interno para inventario y ventas de café de especialidad de Luya, Amazonas. No es una tienda en línea. Stack requerido: PHP 8.2+, MySQL/MariaDB, PDO, MVC, compatible con XAMPP/Windows.

## Qué contiene este paquete
Aplicación PHP completa (`app/`, `public/`, `config/`), assets de marca y productos, SQL de instalación y datos demostrativos, documentación, guías, y pruebas de integración/http/concurrencia. Revisar primero `README.md`, `docs/ARQUITECTURA.md` y `docs/PRUEBAS.md`.

## Funcionalidad ya implementada
- Inicio de sesión con roles administrador/operador, sesiones seguras, CSRF, permisos y contraseñas con hash.
- Panel con ventas, existencias, alertas, favoritos y ventas recientes.
- Productos Geisha, Marsellesa y Sarchi; precios y movimientos de almacén.
- Ventas, salidas atómicas de stock, clientes, Yape/efectivo/transferencia, envíos y comprobantes internos.
- Historial de compras, filtros y reportes CSV; asistente Gemini opcional y temas claro/oscuro.
- Stock negativo ya se rechaza en backend en ventas y movimientos. Mantener esa validación transaccional.
- Teléfono de cliente: validación del lado servidor y formulario para 9 dígitos peruanos que empiezan con 9.
- Se agregó introducción de entrada al dashboard con foto de café, zoom, texto y botón “Entrar al negocio”/“Saltar introducción”. Aparece en la misma pestaña y luego deja ver el dashboard.

## Pendientes para quien continúe
1. Importar `database/install.sql` y `database/demo.sql` en MySQL local y abrir el sitio bajo XAMPP.
2. Validar visualmente la cinemática en escritorio/móvil y claro/oscuro. La versión actual anima una foto existente; si se desea video real de grano, sustituir `assets/cafe-960.webp` por un video/arte autorizado y optimizado, conservando controles de saltar y respetando movimiento reducido.
3. Confirmar creación y edición de clientes con teléfono vacío y válido, y rechazo de números que no sean 9 dígitos o no empiecen por 9.
4. Probar salidas mayores al stock y ventas mayores al stock; el sistema debe rechazar ambas y nunca guardar saldos negativos.
5. Repasar `README.md` y actualizar esta guía al cerrar los pendientes.

## Ejecución rápida
En XAMPP inicia Apache y MySQL. Importa `database/install.sql`; después `database/demo.sql`. Abre `http://localhost/cococho/public/`. Las cuentas académicas de demostración se indican en el README. Si usas otro puerto/contraseña MySQL, ajusta `config/config.php` o variables DB_*.

## Referencia de diseño pedida
La persona usuaria compartió un reel de Facebook como inspiración: una página de café de estética oscura, macro de grano con movimiento cinematográfico y el mensaje “Del grano a tu taza”. Aclaró que la introducción y el dashboard van en la misma pestaña; después de la cinemática se revela el dashboard.

## Seguridad al traspasar
No hay claves de base de datos ni claves API incluidas. Configurar Gemini solo si se cuenta con una clave privada propia en el entorno (`GEMINI_API_KEY`); no guardarla en archivos públicos ni en el chat. Las cuentas Demo son únicamente para datos ficticios de exposición.
