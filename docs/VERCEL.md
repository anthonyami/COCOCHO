# Despliegue en Vercel — preparación y requisitos pendientes

El proyecto conserva su instalación XAMPP y ahora incluye un punto de entrada Vercel en api/index.php, configuración de rutas en vercel.json y vercel-php@0.9.0 (runtime comunitario, PHP 8.5 compatible con este código). El proyecto de ese runtime figura archivado en GitHub al revisar su documentación; no es un runtime PHP mantenido oficialmente por Vercel.

## Estado real

Publicado en https://cococho.vercel.app el 30/10/2026. Base TiDB Cloud Starter cococho, MySQL compatible, en São Paulo; límite de gasto configurado en US$0. Conexión TLS verificada. Variables privadas de conexión y Gemini configuradas en Vercel para producción y preview. La instalación local conserva una base independiente.

## Requisitos

1. Autorizar Vercel mediante `npx vercel login`.
2. Crear una base MySQL/MariaDB accesible desde el servidor, con TLS. TiDB Cloud Starter ofrece compatibilidad MySQL y una cuota gratuita; mantener límite de gasto en 0 y no activar facturación para esta presentación. La compatibilidad SQL debe comprobarse al importar y probar; no se ha validado sobre TiDB.
3. Importar database/install.sql y database/demo.sql en la base vacía, ajustando o retirando CREATE DATABASE/USE si el proveedor asigna un nombre diferente. Importar además database/sessions.sql. No ejecutar los tests HTTP de escritura sobre esa base de presentación.
4. Añadir en Vercel las variables privadas: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, SESSION_DRIVER=database, GEMINI_API_KEY y GEMINI_MODEL=gemini-3.1-flash-lite. DB_SSL_CA debe apuntar al archivo CA de confianza del proveedor disponible dentro del runtime; se verifica el certificado. No colocar contraseñas ni claves dentro del código o del ZIP.
5. Desde la carpeta cococho, vincular el proyecto y desplegar primero en preview. Verificar acceso, permisos, venta con descuento de stock, rechazo por falta de existencias, CSRF, cierre de sesión, CSV y asistente. Después publicar con `npx vercel --prod`.

Las sesiones se almacenan en web_sessions mediante una conexión PDO independiente y bloqueo transaccional por sesión. Se activan en Vercel o con SESSION_DRIVER=database. Localmente, sin esa variable, permanece el comportamiento de sesiones en disco. Debe conservarse la misma base entre las instancias de la función.

La API de Gemini puede consumir hasta 40 segundos con sus dos intentos; la función está configurada hasta 60 segundos, sujeto a compatibilidad y límites efectivos del plan/runtime.

## Preparación comprobada localmente

- Sintaxis PHP de los nuevos archivos y modificaciones.
- Escritura, lectura, validación y eliminación de sesión con el handler SQL.
- Autenticación y diez pantallas HTTP 200 usando sesiones SQL en un servidor de prueba local.
- Build remoto y despliegue de producción completados.
- Inicio de sesión y diez pantallas comprobados HTTP 200 en producción.
- Venta online de 0.001 kg confirmada por S/0.06, con descuento a 19.999 kg; rechazo de stock insuficiente comprobado. Venta de prueba retirada y saldo restaurado a 50.000 kg.
- Gemini en producción respondió a un saludo (HTTP 200).
- CSS y assets accesibles; ruta privada config/ai.php bloqueada.
- Corrección de compatibilidad de constantes TLS para PHP 8.5; cookies de sesión seguras en Vercel.

## Referencias

- https://vercel.com/docs/functions/runtimes
- https://github.com/vercel-community/php
- https://docs.pingcap.com/tidbcloud/create-tidb-cluster-serverless/

Los pasos de requisitos anteriores se conservan como referencia para futuras instalaciones. Las credenciales y archivos de migración temporales están fuera de los entregables. El runtime PHP es comunitario; las cuotas de TiDB, Vercel y Gemini siguen aplicando.
