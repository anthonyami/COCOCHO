# COCOCHÓ — Sistema de Gestión de Inventarios y Ventas

Aplicación administrativa local para café tostado Geisha, Sarchi y Marsellesa. PHP 8.2, PDO, MySQL/MariaDB, programación orientada a objetos y MVC. Interfaz en español, moneda PEN y zona horaria America/Lima. Funciona sin conexión a Internet una vez instalado XAMPP. No requiere Composer, Node ni servicios externos para funcionar.

## Instalación en XAMPP para Windows 10

### 1. Copiar el proyecto

1. Instala XAMPP con PHP 8.2 y MySQL/MariaDB si aún no lo tienes.
2. Extrae `COCOCHO-XAMPP.zip`. Copia la carpeta **cococho** completa dentro de `C:\xampp\htdocs\`.
3. Comprueba que exista `C:\xampp\htdocs\cococho\public\index.php`. Evita dejar una carpeta `cococho\cococho` por error.
4. Abre el panel de XAMPP e inicia **Apache** y **MySQL**. Ambos deben indicar que están ejecutándose.

### 2. Instalar la base de datos

1. Abre `http://localhost/phpmyadmin`.
2. En la pestaña **Importar**, selecciona `C:\xampp\htdocs\cococho\database\install.sql` y ejecuta la importación. Creará la base `cococho` y sus tablas. Debe hacerse en una base nueva, sin tablas anteriores de este proyecto.
3. Para cargar datos de ejemplo, selecciona la base **cococho**, vuelve a **Importar** y carga `database\demo.sql`. Este segundo archivo contiene usuarios de ejemplo, tres cafés, cuatro clientes, cinco ventas y su kardex coherente.
4. Importa `demo.sql` una sola vez. No lo combines con `scripts\seed.php`: son alternativas para cargar los mismos ejemplos.

### 3. Revisar la conexión

Abre `C:\xampp\htdocs\cococho\config\config.php` con un editor. Los valores predeterminados corresponden a una instalación local habitual de XAMPP:

```php
'host' => getenv('DB_HOST') ?: '127.0.0.1',
'port' => getenv('DB_PORT') ?: '3306',
'database' => getenv('DB_NAME') ?: 'cococho',
'username' => getenv('DB_USER') ?: 'root',
'password' => getenv('DB_PASS') ?: '',
```

Si configuraste otra contraseña o puerto de MySQL, reemplaza el valor predeterminado correspondiente. `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` permiten configurar el entorno sin cambiar el código. No se utiliza un archivo `.env`.

La extensión `pdo_mysql` debe estar habilitada en `C:\xampp\php\php.ini` (normalmente viene activa). Reinicia Apache después de cambiar `php.ini`.

En despliegues serverless (Vercel), define `SESSION_DRIVER=database`: las sesiones se guardan en la tabla `web_sessions`, ya incluida en `install.sql` (también disponible por separado en `database\sessions.sql`). Ver `docs\VERCEL.md`.

### 4. Abrir el sistema

Abre **http://localhost/cococho/public/** en Chrome, Edge o Firefox. No abras el archivo PHP con doble clic. Si Apache usa el puerto 8080, la dirección será `http://localhost:8080/cococho/public/`.

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador | `admin@cococho.demo` | `CocochoDemo2026!` |
| Operador | `operador@cococho.demo` | `OperadorDemo2026!` |

Estas credenciales son de uso interno. Cambia las contraseñas antes de registrar datos reales. Las contraseñas están almacenadas como hashes.

## Recorrido recomendado

1. Inicia sesión como administrador. El resumen muestra ventas del día y mes, stock, productos más vendidos y alerta para Marsellesa.
2. Abre **Productos** y edita el precio o mínimo de Geisha. La cantidad de stock se mantiene a través de movimientos, evitando cambios sin trazabilidad.
3. En **Movimientos**, registra una entrada de `1.000` kg con un motivo. Verifica el nuevo saldo y su historial.
4. En **Clientes**, registra un cliente o utiliza **Público general** para una venta de mostrador. El documento es opcional; cuando se indica, debe tener 8 dígitos para DNI u 11 para RUC. No se realiza validación externa del documento.
5. En **Ventas → Registrar venta**, selecciona el cliente, medio de pago y café. Agrega una o varias líneas distintas. Ingresa `0.250` kg y revisa el cálculo automático. Puedes ajustar el precio por kg para la venta sin modificar el catálogo.
6. Confirma. Se guardarán la venta, sus detalles y salidas en una sola transacción. El comprobante se puede consultar e imprimir o guardar como PDF con el diálogo del navegador.
7. Prueba una cantidad superior al stock: el formulario bloqueará la confirmación. El servidor vuelve a validar incluso si se omite la validación JavaScript.
8. Revisa el historial del cliente, el inventario y **Reportes**. Filtra fechas y exporta los CSV de ventas, productos, días, meses y movimientos.
9. Cierra sesión y entra como operador para comprobar los permisos.

Usa punto decimal en los datos almacenados: hasta tres decimales en kg y dos en precios. El navegador puede presentar la entrada localizada. Cada subtotal se redondea al céntimo y el total suma esos subtotales. La fecha de cada operación la asigna el servidor al registrarla.

## Permisos

| Función | Administrador | Operador |
| --- | --- | --- |
| Resumen, consulta de productos y movimientos | Sí | Sí |
| Crear/editar productos; entradas y salidas manuales | Sí | No |
| Registrar ventas y consultar/imprimir comprobantes | Sí | Sí |
| Crear/editar clientes y consultar compras | Sí | Sí |
| Reportes y exportación CSV | Sí | No |
| Crear usuarios | Sí | No |
| Cambiar contraseña propia | Sí | Sí |

Los permisos se validan en el servidor. Las sesiones caducan tras 30 minutos de inactividad. Cinco fallos por combinación de cuenta e IP bloquean nuevos intentos durante 15 minutos. El administrador puede crear cuentas adicionales en **Usuarios**. La contraseña nueva debe tener entre 12 y 72 caracteres.

## Búsqueda, paginación e iconos

Los listados de productos, clientes, ventas y movimientos muestran 20 registros por página. La búsqueda y el filtro de pago se procesan en el servidor; los totales visibles, reportes y exportaciones CSV se calculan sobre todo el conjunto filtrado, no solo sobre la página actual. Los iconos son SVG locales generados con el helper `icon()` de `app/bootstrap.php`: no hay CDN, framework de frontend ni paso de compilación.

## Organización y mantenimiento

```text
cococho/
  app/
    Controllers/AppController.php   Coordinación de solicitudes, permisos y respuestas
    Core/                          PDO, sesión, CSRF y validación
    Models/                        Consultas y reglas transaccionales
    Views/                         Vistas PHP y componentes de tablas
    bootstrap.php                  Autocarga y funciones de presentación
  config/config.php                Conexión a la base de datos
  database/install.sql             Tablas InnoDB, restricciones e índices
  database/demo.sql                Datos de ejemplo opcionales
  public/index.php                 Controlador frontal, único punto de entrada web
  public/assets/                   CSS y JavaScript, sin CDN
  scripts/                         Carga demo y creación de administrador por CLI
  tests/                           Pruebas de integración, concurrencia y HTTP
  docs/                            Arquitectura y evidencias
```

La ruta `index.php?r=...` permite ejecutar MVC sin configurar reescrituras de URL. El código de aplicación no se sirve directamente: los `.htaccess` deniegan el acceso a la raíz privada y permiten exclusivamente `public/`. XAMPP debe respetar `AllowOverride All`. En otro servidor, configura el DocumentRoot directamente a `public/`; no expongas `config/`, `database/`, `scripts/` ni `tests/`.

Para desarrollar sin Apache, con la base instalada:

```powershell
cd C:\xampp\htdocs\cococho
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

Abre `http://127.0.0.1:8080/`. El servidor integrado es para desarrollo local. Detén ese servidor con Ctrl+C.

## Pasar a datos reales

1. Conserva un respaldo de la base de ejemplo para la presentación.
2. Crea una base nueva, por ejemplo `cococho_real`, cambiando el nombre en las dos primeras instrucciones de una copia de `install.sql` antes de importarla. Configura ese mismo nombre en `config.php`.
3. **No importes demo.sql** en esa base. Crea tu primer administrador desde una consola:

```powershell
cd C:\xampp\htdocs\cococho
C:\xampp\php\php.exe scripts\create-admin.php
```

4. Introduce nombre, correo y contraseña propia. La contraseña es visible en esta consola local; no la ejecutes durante una proyección. El script no se puede ejecutar por HTTP.
5. Registra productos, precios reales y clientes, incluido un cliente denominado Público general si lo necesitas. Carga los saldos iniciales mediante entradas con motivo “Saldo inicial verificado”.
7. Utiliza un usuario MySQL propio con permisos SELECT, INSERT y UPDATE sobre esa base para el funcionamiento habitual; reserva las credenciales de instalación para crear tablas y respaldos. `root` sin contraseña se proporciona solo para la instalación local de XAMPP.

El sistema controla café tostado listo para la venta. Las ventas confirmadas son inmutables en esta versión: no existe edición, eliminación ni anulación de ventas. Un ajuste de inventario con motivo no revierte el ingreso de una venta. No incluye facturación SUNAT, compras a proveedores, transformación de café verde ni contabilidad fiscal.

## Respaldo y recuperación

Desde phpMyAdmin selecciona la base, pulsa **Exportar**, formato SQL, y guarda una copia fuera de la carpeta web. Hazlo regularmente y antes de modificar la estructura. Para recuperar, importa el respaldo en una base nueva y actualiza la configuración. Un CSV de reporte no reemplaza el respaldo SQL porque no incluye todos los datos y relaciones.

## Pruebas

Consulta `docs/PRUEBAS.md` para los resultados efectivamente ejecutados y límites. Las pruebas CLI necesitan PHP con PDO MySQL y una base aislada nueva cuyo nombre termine en `_test`:

```powershell
cd C:\xampp\htdocs\cococho
$env:DB_NAME = 'cococho_evaluacion_test'
$env:DB_PORT = '3306'
$env:DB_USER = 'root'
$env:DB_PASS = ''
C:\xampp\php\php.exe tests\integration.php
C:\xampp\php\php.exe tests\concurrency.php
```

`integration.php` se niega a sobrescribir una base existente. Conserva sus datos para inspección. `concurrency.php` usa esa misma base de pruebas ya instalada. Las pruebas HTTP requieren otro entorno con `install.sql` + `demo.sql`, un servidor local y Node 18 o posterior:

```powershell
$env:TEST_URL = 'http://127.0.0.1:8080/index.php'
node tests/http.mjs
```

Las pruebas HTTP crean un cliente de prueba. Ejecútalas solo en un entorno de prueba aislado; no en el negocio real. Elimina las variables de prueba de la consola al volver a usar la base habitual, o abre una consola nueva.

## Solución de problemas

- **Apache no inicia:** revisa el conflicto de puertos 80/443 en XAMPP. Si cambias el puerto, inclúyelo en la URL.
- **No conecta o HTTP 503:** inicia MySQL, revisa host, puerto, usuario y contraseña; importa las tablas. Los detalles técnicos se registran en el log de PHP/Apache, sin mostrarse al usuario.
- **“could not find driver” en el log:** habilita `extension=pdo_mysql` en `php.ini` y reinicia Apache.
- **403 al abrir `/cococho/`:** utiliza `/cococho/public/`. El acceso directo a las carpetas privadas está bloqueado a propósito.
- **CSRF vencido (419):** recarga el formulario e inicia sesión de nuevo si caducó. No envíes una pestaña antigua después de cambiar de cuenta.
- **Correo o contraseña incorrectos:** comprueba que importaste los datos de ejemplo o creaste un administrador. Los dos SQL se importan por separado.
- **Reporte vacío:** ajusta las fechas. El SQL de ejemplo conserva las fechas de octubre de 2026. El script alternativo `seed.php` genera ejemplos relativos al día de ejecución sobre tablas vacías.
- **No puedes registrar ventas:** crea un cliente y productos activos, carga una entrada de inventario y verifica cantidades positivas. La cantidad se valida nuevamente al confirmar.
- **Tablas pequeñas en un teléfono:** se desplazan horizontalmente para conservar todas sus columnas.
