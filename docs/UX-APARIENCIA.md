# Apariencia y experiencia de uso

La barra superior incluye Apariencia. También está disponible en Mi cuenta.

- Claro, Oscuro y Automático según el sistema operativo.
- Preferencia guardada por navegador, con aplicación antes del primer dibujo y sincronización entre pestañas del mismo origen.
- Densidad compacta opcional para tablas.
- Reducción de animaciones; también se respeta la preferencia del sistema.
- Buscador de ventas por texto y filtro por método de pago sobre el período seleccionado. El total superior corresponde al período completo, como indica su etiqueta.
- Búsquedas de clientes y productos con contador y mensaje cuando no hay coincidencias.
- Fotografías ampliables con cierre por botón o Escape y foco de teclado gestionado por dialog.
- Avisos con cierre manual. Los errores no desaparecen solos.
- Menú con nombres accesibles y página actual marcada.
- Mascota con estado visual de espera durante consultas reales.
- Cabeceras, tablas, formularios y asistente adaptados al modo oscuro. Logo original preservado.
- Comprobantes impresos sobre fondo blanco independientemente del tema visual.

## Comprobación ejecutada, 30/10/2026

Revisión visual mediante navegador en escritorio de 1440 px y móvil de 390 px. Se identificaron y corrigieron cabeceras claras en oscuro, contraste del indicador de entrega y controles de navegación móvil.

Se verificaron la persistencia de tema y densidad al recargar/navegar, la selección claro/oscuro, la apertura/cierre de fotografías, la búsqueda sin resultados y el filtro Yape (dos ventas visibles). Capturas guardadas en docs/capturas. Se comprobaron sintaxis PHP/JavaScript y respuestas HTTP 200 de diez pantallas autenticadas más los tres nuevos assets.

No se ejecutó impresión física ni una nueva prueba transaccional de ventas para esta actualización de presentación. No se generaron imágenes decorativas adicionales: se conservaron las fotografías de producto, el logo y la mascota existentes.

## Actualización de interfaz, 11/12/2026

- Sidebar con logo compacto de 88 px dentro de una tarjeta blanca; se eliminó la banda de 210 px y la deformación del icono del panel.
- Botones principales de 44 px y secundarios de 36 px; navegación lateral de 44 px.
- Iconos SVG locales mediante el helper `icon()`, sin framework ni CDN. Animaciones solo con `transform` y desactivadas con `prefers-reduced-motion`.
- Búsqueda y paginación server-side de 20 registros por listado, con totales completos.
- Corregido el prefijo duplicado “S/ S/” en los botones rápidos de venta y la doble codificación UTF-8 de `app.js`.
- Corregido el desbordamiento horizontal de “Registrar venta” en móvil: la tabla del carrito ahora se desplaza dentro de su tarjeta sin ensanchar la página.
- Verificado con emulación real de celular (390×844) en dashboard, productos, venta, clientes, ventas, movimientos, reportes y login, además de escritorio 1440×1000, tema claro/oscuro y pantalla de acceso.
