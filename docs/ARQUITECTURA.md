# Diseño del sistema

## Capas MVC y orientación a objetos

El navegador envía solicitudes al controlador frontal `public/index.php`. `AppController` valida sesión, permisos, CSRF y datos de entrada; coordina modelos y renderiza vistas. `Store` encapsula PDO y consultas preparadas. `Inventory`, `Sale` y `Auth` especializan el acceso a datos con reglas de negocio. `Database` centraliza la conexión y `Security` concentra validación, sesión y tokens. Las vistas solo presentan datos y generan formularios; JavaScript mejora la interacción, sin reemplazar las validaciones del servidor.

```mermaid
flowchart LR
  B[Navegador: HTML, CSS, JavaScript] --> F[public/index.php]
  F --> C[AppController]
  C --> M[Auth / Inventory / Sale / Store]
  M --> P[Database: PDO]
  P --> DB[(MySQL / MariaDB InnoDB)]
  C --> V[Views]
  V --> B
```

## Clases implementadas

```mermaid
classDiagram
  Store <|-- Inventory
  Store <|-- Sale
  Store <|-- Auth
  AppController --> Store
  AppController --> Inventory
  AppController --> Sale
  AppController --> Auth
  AppController --> Security
  Store --> Database
  class AppController {
    +handle(route)
    -mutate(route)
    -dates()
    -view(view, data)
    -csv(rows)
  }
  class Store {
    #PDO db
    +all(sql, params)
    +one(sql, params)
    +run(sql, params)
    +products()
    +clients()
    +sales(from, to)
    +movements(from, to)
    +top(from, to)
  }
  class Inventory {
    +save(data)
    +move(data, user)
  }
  class Sale {
    +create(data, user) int
  }
  class Auth {
    +login(email, password) bool
  }
  class Security {
    +start()
    +token() string
    +verify()
    +requireAdmin()
    +decimal(value, scale) int
  }
  class Database {
    +connection() PDO
  }
```

## Modelo relacional

```mermaid
erDiagram
  USERS ||--o{ SALES : registra
  USERS ||--o{ INVENTORY_MOVEMENTS : realiza
  CLIENTS ||--o{ SALES : compra
  SALES ||--|{ SALE_ITEMS : contiene
  PRODUCTS ||--o{ SALE_ITEMS : referencia
  PRODUCTS ||--o{ INVENTORY_MOVEMENTS : modifica
  SALES o|--|{ INVENTORY_MOVEMENTS : genera
  USERS {
    int id PK
    varchar email UK
    varchar password_hash
    enum role
  }
  PRODUCTS {
    int id PK
    varchar sku UK
    enum variety
    decimal price
    decimal stock
    decimal min_stock
  }
  CLIENTS {
    int id PK
    varchar name
    varchar document UK
  }
  SALES {
    bigint id PK
    int client_id FK
    int user_id FK
    decimal total
    char request_key UK
    datetime created_at
  }
  SALE_ITEMS {
    bigint id PK
    bigint sale_id FK
    int product_id FK
    varchar product_name
    decimal quantity
    decimal price
    decimal subtotal
  }
  INVENTORY_MOVEMENTS {
    bigint id PK
    int product_id FK
    int user_id FK
    bigint sale_id FK
    enum type
    decimal quantity
    decimal balance
  }
```

`login_attempts` es una tabla auxiliar para limitar fallos de autenticación; no guarda contraseñas ni correos en texto plano. El documento del cliente es NULL cuando no se indica para permitir varios clientes sin documento. No se borran registros relacionados: las claves foráneas conservan la integridad. Las ventas almacenan nombre de producto y precio de esa operación para que las ediciones del catálogo no cambien comprobantes anteriores.

## Secuencia de confirmación de venta

```mermaid
sequenceDiagram
  actor U as Administrador u operador
  participant C as AppController
  participant S as Sale
  participant D as MariaDB / MySQL
  U->>C: POST sale.save + CSRF + líneas + request_key
  C->>C: Verificar sesión y CSRF
  C->>S: create(datos, usuario)
  S->>S: Validar cantidades, precios, pago, duplicados
  S->>D: BEGIN
  S->>D: Buscar request_key y cliente
  loop Productos ordenados por ID
    S->>D: SELECT producto FOR UPDATE
    S->>S: Comprobar stock y calcular subtotal
  end
  alt Stock suficiente
    S->>D: INSERT sales y sale_items
    S->>D: UPDATE stock e INSERT movimientos
    S->>D: COMMIT
    S-->>C: ID de venta
    C-->>U: Redirigir al comprobante interno
  else Falta de stock o error
    S->>D: ROLLBACK
    S-->>C: Error validado
    C-->>U: Mensaje y formulario recuperado
  end
```

Los bloqueos `FOR UPDATE` serializan operaciones sobre las mismas existencias. El orden de ID reduce conflictos entre ventas de varios productos. Una clave única por intento evita duplicar una venta al reenviar el formulario. No se reservan existencias al seleccionar productos: se vuelven a comprobar dentro de la transacción al confirmar.

Los kilogramos se validan y calculan en milésimas enteras; los importes en céntimos enteros. MySQL almacena DECIMAL. Esto evita errores acumulados de números flotantes en el cálculo monetario del servidor. Las fechas finales de filtros incluyen todo el día utilizando un límite superior exclusivo del día siguiente.

## Casos de uso principales

| Actor | Caso de uso | Resultado |
| --- | --- | --- |
| Ambos | Iniciar/cerrar sesión | Acceso autenticado y sesión terminada |
| Administrador | Mantener productos | Código único, variedad, precio y mínimo guardados |
| Administrador | Registrar entrada/salida | Saldo actualizado y movimiento con motivo |
| Ambos | Gestionar cliente | Datos editables e historial consultable |
| Ambos | Confirmar venta | Encabezado, detalle, stock y kardex consistentes |
| Ambos | Consultar/imprimir comprobante | Documento interno con precio histórico |
| Administrador | Consultar/exportar reportes | Resultados filtrados por fechas en CSV |
| Administrador | Crear usuario | Cuenta con contraseña hasheada y rol asignado |

## Controles de seguridad

- PDO con parámetros y emulación desactivada. Los nombres de tablas y las consultas se definen en código.
- Hash de contraseña y verificación nativos de PHP; regeneración de sesión al autenticar.
- Cookie HttpOnly, SameSite=Lax y Secure cuando la conexión es HTTPS.
- Sesión con tiempo de inactividad, límite de intentos, cierre por POST y CSRF en todas las mutaciones.
- Comprobación de permisos en servidor, incluida la descarga CSV.
- Escapado HTML y protección contra fórmulas al exportar texto a CSV.
- CSP con scripts y estilos locales; sin dependencias externas.
- Logs técnicos separados de los mensajes para el usuario.
- Transacciones InnoDB, restricciones y claves foráneas.

## Límites de la versión

Sistema local académico para volúmenes pequeños. Los listados de productos, clientes, ventas y movimientos usan paginación server-side de 20 registros con búsqueda y filtros en SQL; los totales, reportes y exportaciones se calculan sobre el conjunto completo. Para crecimiento sería necesario incorporar auditoría de cambios del catálogo. No hay recuperación de contraseña por correo, anulaciones de ventas, ventas a crédito, impuestos desglosados ni facturación electrónica. Las validaciones de DNI/RUC son de formato, sin consulta de identidad. La interfaz permite editar el precio por kg en cada venta; el comprobante conserva el precio utilizado.
