# Verificación ejecutada

Fecha: 30 de octubre de 2026, America/Lima.

## Entorno

- Windows, PHP **8.2.35** portátil, extensión PDO MySQL (`work/php/php.exe`).
- MariaDB **10.11.14** portátil con motor InnoDB, escuchando en `127.0.0.1:3307`.
- Servidor integrado de PHP escuchando en `127.0.0.1:8088`, con DocumentRoot en `outputs/cococho/public/`.
- Node.js v24.16.0 para ejecución de pruebas HTTP automáticas y capturas Headless vía Chrome DevTools Protocol (CDP).
- Google Chrome 126+ en modo `--headless=new` para validación visual real (escritorio 1440×900 / 1440×1080 y móvil 390×844).
- Base de datos demo `cococho` con 50.000 kg totales distribuidos en Geisha (20 kg), Marsellesa (15 kg) y Sarchi (15 kg), todos a S/ 60.00/kg.
- Bases de prueba aisladas (`_test`) para pruebas de integración y concurrencia sin afectar los datos de demostración.

## Resultados comprobados

| Verificación | Resultado observado |
| --- | --- |
| `php -l` sobre todos los archivos PHP | **Aprobado** (0 errores de sintaxis) |
| `node --check public/assets/app.js` | **Aprobado** (0 errores de sintaxis) |
| Importación de `install.sql` y `demo.sql` | **Aprobado** (3 productos, 50.000 kg stock total, clientes, ventas y kardex) |
| `tests/integration.php` (base aislada `_test`) | **23 comprobaciones aprobadas** |
| `tests/concurrency.php` (procesos concurrentes) | **2 comprobaciones aprobadas** (bloqueo `FOR UPDATE` e integridad de stock) |
| `tests/http.mjs` (servidor HTTP local) | **41 comprobaciones aprobadas** (+4 de envíos y validación) |
| Capturas visuales reales en Headless Chrome | **6 capturas generadas y verificadas** en `docs/capturas/` |

---

### 1. Integración: 23 comprobaciones (`tests/integration.php`)

- Entradas de inventario y actualización de stock con precisión decimal de 3 dígitos.
- Salidas fraccionarias manuales y control de mermas.
- Rechazo en servidor de salidas manuales que superen existencias.
- Cálculo monetario exacto: 0.250 kg × S/ 85.00 = S/ 21.25.
- Descuento atómico de existencias al confirmar venta.
- Reenvío idempotente mediante clave única (`request_key`) que no duplica venta ni salida.
- Venta con varios productos: reversión completa (rollback) si uno de los ítems carece de stock.
- Integridad de cabecera, detalle y movimientos tras error transaccional.
- Rechazo de líneas de productos duplicados en la misma operación.
- Rechazo de cantidades negativas o que excedan 3 decimales en kilogramos.
- Rechazo de métodos de pago no autorizados (restringido a Efectivo, Yape y Transferencia).
- Rechazo de clientes inexistentes y productos inactivos.
- Consumo exacto del saldo total dejando existencias en 0.000 kg.
- Bloqueo transaccional de ventas cuando el saldo es cero.
- Coincidencia matemática exacta entre el saldo actual y la suma algebraica de movimientos del kardex.
- Protección de inyección SQL mediante consultas preparadas PDO con nombres de tabla y campos estáticos.
- Escapado HTML nativo (`htmlspecialchars`) para protección XSS.
- Generación de token CSRF criptográficamente seguro (64 caracteres hexadecimales).
- Verificación segura de contraseñas con hash nativo `password_hash` (BCrypt).
- Rechazo de credenciales inválidas y bloqueo por fuerza bruta tras 5 intentos fallidos (ventana de 15 minutos).

---

### 2. Concurrencia: 2 comprobaciones (`tests/concurrency.php`)

Se creó un producto aislado con 1.000 kg. Dos procesos PHP independientes ejecutados en paralelo intentaron vender 0.750 kg cada uno sobre el mismo ítem.
- **Resultado:** Gracias al bloqueo de fila `FOR UPDATE` y transacción serializada, exactamente **1 venta se confirmó** (Venta guardada) y **1 venta fue rechazada** (`DomainException: Stock insuficiente`).
- **Saldo final:** **0.250 kg** exactos en base de datos, con un único detalle de venta y un único registro de kardex generado.

---

### 3. HTTP y Envíos: 41 comprobaciones (`tests/http.mjs`)

Se evaluó el comportamiento completo del servidor web y las nuevas funciones de despacho y entrega:
- Redirección obligatoria a login sin sesión activa.
- Validación de CSRF en login y mutaciones (rechazo 419 en caso de omisión o token incorrecto).
- Sesión autenticada de administrador con acceso a todas las pantallas (`dashboard`, `products`, `movements`, `sales`, `sale-new`, `clients`, `reports`, `users`, `account`, `receipt`).
- Exportación CSV de ventas con contenido real de base de datos.
- Validación y rechazo (422) ante rangos de fecha inválidos.
- Creación y edición de productos y clientes con persistencia inmediata.
- Registro de entradas manuales de inventario con actualización de existencias.
- Registro de venta en mostrador (local) con descuento de existencias.
- Prevención de duplicados por reenvío HTTP manteniendo el mismo comprobante.
- Rechazo del servidor ante ventas que superen el stock disponible con mensaje contextual y formulario recuperado.
- **Prueba de envíos a domicilio (nueva):** Se intentó registrar una venta con modalidad de envío y DNI inválido (4 dígitos). El servidor rechazó la operación y devolvió el mensaje: *"Para envíos, ingrese nombre completo, DNI de 8 dígitos y dirección"*.
- **Prueba de envío exitoso (nueva):** Se registró una venta con modalidad de envío a domicilio, nombre completo, DNI de 8 dígitos (`87654321`) y dirección (`Jr. Comercio 520, Luya`). La venta se confirmó y el comprobante interno renderizó el bloque estructurado de **Información de Envío a Domicilio**.
- Cierre de sesión y revocación inmediata de acceso.
- Inicio de sesión como Operador y comprobación de permisos: acceso denegado (403) a reportes, usuarios, descargas CSV y modificación de catálogo. Permiso otorgado para consultar inventario y registrar ventas.

---

### 4. Verificación de Interfaz y UX/UI (Navegador Chrome)

Se capturaron y revisaron las siguientes pantallas en `docs/capturas/`:

1. **`dashboard-desktop.png` (1440×900):**
   - Paleta de color verde bosque (`#123b2c`) y crema (`#f7f5ef`).
   - Hero principal con fotografía real de los empaques de café (`assets/cafe-960.webp`) en el lateral derecho.
   - Píldoras de presentaciones oficiales: **¼ kg (250 g) S/ 15**, **½ kg (500 g) S/ 30**, **1 kg S/ 60**.
   - Tarjetas de resumen con indicadores de ventas del día, ventas del mes, stock total (**50.000 kg**) y alertas.
   - Existencias por variedad con marcas distintivas y estado de disponibilidad.

2. **`dashboard-collapsed.png` (1440×900):**
   - Botón lateral compacto tipo panel (inspirado en TikTok / Arc), con icono SVG limpio y accesible.
   - Modo riel de 72 px de ancho: el logo se contrae a un monograma `"CÓ"` nítido sin superposiciones de texto.
   - Enlaces numerados (`01` a `07`) centrados con tooltips flotantes al pasar el cursor.
   - Transición CSS fluida entre modo expandido y contraído, persistiendo en `localStorage`.

3. **`dashboard-mobile.png` y `dashboard-mobile-menu-open.png` (390×844):**
   - Menú responsive con botón toggle compacto en el topbar.
   - Despliegue en panel lateral con fondo difuminado (`backdrop-filter`) y botón de cierre `✕`.
   - Disposición vertical adaptable de tarjetas y tablas con desplazamiento horizontal preservado.

4. **`sale-new-desktop.png` (1440×1080):**
   - Atajo rápido visual con fotografía del empaque (`assets/250-128.webp`) y 3 tarjetas por variedad (Geisha, Marsellesa y Sarchi).
   - Botones rápidos de un clic para añadir presentaciones oficiales: `+ 250 g (S/ 15)`, `+ 500 g (S/ 30)` y `+ 1 kg (S/ 60)`.
   - Selector de modalidad de entrega: al elegir *"Entrega en local"*, los campos de destinatario permanecen ocultos; al elegir *"Envío a domicilio"*, se despliega el contenedor con validación de nombre, DNI de 8 dígitos y dirección, incluyendo botón *"Copiar datos del cliente"*.
   - Resumen lateral flotante con cálculo en tiempo real de peso acumulado, subtotal e importe a cobrar.

5. **`comprobante-envio-desktop.png` (1440×980):**
   - Renderizado del comprobante interno V-000011 con bloque de despacho a domicilio:
     - Destinatario: Ana Torres Ramos.
     - DNI del destinatario: 12345678.
     - Dirección de entrega: Jr. Triunfo 320, Luya, Amazonas.
   - Método de pago Yape, desglose de producto (0.250 kg a S/ 60.00 = S/ 15.00) y total pagado.
   - Reglas CSS optimizadas para diálogo de impresión (`window.print()`).

---

## Límites de la verificación

- Las pruebas se ejecutaron sobre el entorno local con PHP 8.2 y MariaDB 10.11 en Windows. La aplicación mantiene compatibilidad con MySQL 8.0 y despliegues Apache/XAMPP locales.
- No se emiten boletas ni facturas electrónicas hacia SUNAT; los comprobantes son de control interno administrativo.

Actualización de interfaz interna: sintaxis PHP revisada en layout, productos y clientes. Inspección visual en navegador de Productos y Registrar venta. Se añadieron accesos a formularios y estilos internos separados; no se ejecutó una nueva suite transaccional para estos cambios de presentación.
