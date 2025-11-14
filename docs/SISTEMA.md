# Sistema de Ventas e Inventario (PHP + MySQL + JS)

Este documento describe en detalle el funcionamiento del sistema: módulos, permisos, flujos, API, base de datos, configuración, seguridad, y comportamiento en dispositivos móviles.

## Panorama general

- Backend: PHP (PDO MySQL), arquitectura simple tipo MVC por páginas.
- Frontend: HTML/CSS/JS vanilla + Chart.js + Bootstrap Icons.
- Autenticación: Usuarios con roles (admin, seller). Sesiones + CSRF tokens.
- Módulos principales:
  - Dashboard
  - Productos, Categorías, Proveedores
  - Compras (Entradas) y Comprobantes
  - Punto de Venta (POS)
  - Facturación (facturas)
  - Clientes
  - Reportes (gráficas e históricos)
  - Configuración (empresa, moneda)

## Roles y permisos

- admin: acceso total a todos los módulos.
- seller: acceso a POS, productos (solo ver), reportes (ver), sin acceso a clientes/proveedores/categorías de administración avanzada.
- La lógica de permisos se centraliza en `src/helpers.php` (check_permission/require_permission, is_admin).

## Seguridad

- Sesiones seguras con cookies HttpOnly.
- CSRF: funciones `csrf_token()` y verificación en endpoints de escritura.
- Validaciones de entrada y consultas preparadas (PDO) en APIs.
- Formato de errores JSON para peticiones AJAX.

## Configuración

- Tabla `settings` (clave-valor) almacena: nombre/logo/razón social, impuestos, moneda (símbolo y posición), etc.
- En PHP se usa `money($monto)` y en JS `fmtCurrency(n)` para formato consistente (comas para miles; símbolo a izquierda/derecha según configuración).

## POS (Punto de Venta)

- Búsqueda por código y por texto.
- Al presionar Enter en el campo de código, agrega directo al carrito.
- Carrito persistido en `localStorage` por usuario: `pos_cart_u_<user_id>`.
- Persistencia de cliente seleccionado (`pos_client_u_<user_id>`) y método de pago (`pos_payment_u_<user_id>`).
- Botón "Limpiar" borra carrito, cliente y resetea método de pago.
- "Cobrar" registra venta; "Facturar" crea factura ligada a la venta.

## Facturación

- Tabla `invoices` enlaza con `sales` y `clients`.
- Flujo: se crea una venta (ticket). Si se requiere, se emite una factura (`invoices`) y luego se actualiza `sales.invoice_id`.
- Impresión de factura con logo empresa y datos mínimos del cliente (nombre y teléfono), alineado a requisitos.

## Reportes

- Gráfica de ventas últimos 30 días, productos más vendidos, inventario bajo.
- Sección admin: historial de ventas con filtros (fecha, cliente, vendedor), paginación y totales condicionados.
- "Ventas del Mes" (solo admin): tarjeta con selector de período (mes actual, año completo, mes específico) que consulta `api/reports.php?type=month_sales`.
- Exportaciones CSV básicas.

## Responsivo (móvil)

- Sidebar oculto en pantallas pequeñas; botón hamburguesa visible (<992px) con overlay.
- Tablas con desplazamiento horizontal en <768px.
- Barras superiores apiladas verticalmente en móvil para evitar desbordes.

## API (endpoints principales)

- `api/products.php` (CRUD, listado con categoría/proveedor)
- `api/sales.php` (crear venta con items)
- `api/invoices.php` (crear/listar facturas filtradas/paginadas)
- `api/clients_search.php` (autocomplete cliente)
- `api/sales_list.php` (histórico admin con filtros/paginación)
- `api/reports.php`:
  - `type=daily` ventas últimos 30 días
  - `type=monthly` ventas últimos 12 meses
  - `type=top_products` top productos por unidades
  - `type=low_stock` productos con stock bajo (vista)
  - `type=month_sales` (solo admin) total por mes actual / año / mes específico
- `api/settings.php` (guardar configuración; admin)

Todas las respuestas devuelven `success` y, en su caso, `data` y `meta`.

## Esquema de base de datos (resumen)

- roles(id, name, description)
- users(id, username, email, password, role_id, full_name, is_active, created_at, last_login)
- categories(id, name, description)
- suppliers(id, name, contact_name, phone, email, address)
- products(id, code, name, category_id, supplier_id, description, price, cost, stock, stock_min, barcode, image, is_active)
- purchases(id, supplier_id, user_id, invoice_number, total, created_at, notes)
- purchase_items(id, purchase_id, product_id, quantity, unit_cost, subtotal)
- clients(id, name, document, phone, email, address)
- sales(id, user_id, customer_name, customer_document, invoice_id, total, tax, discount, payment_method, status, created_at)
- sale_items(id, sale_id, product_id, quantity, unit_price, subtotal)
- invoices(id, invoice_number, sale_id, client_id, user_id, created_at)
- settings(id, key, value)
- password_resets(id, user_id, token, expires_at, created_at)
- activity_logs(id, user_id, action, details, ip, level, created_at)
- Vistas: low_stock_products, top_sold_products

Relaciones y claves foráneas definidas para mantener integridad (ver `schema.sql`).

## Flujos clave

1) Venta simple (ticket)
- POS agrega productos -> confirmar -> inserta en `sales` + `sale_items`.
- Ticket imprimible en `receipt.php`.

2) Facturación
- Desde venta, crear factura -> inserta en `invoices` (sale_id, client_id, user_id).
- Actualiza `sales.invoice_id` con el id de la factura.
- Impresión en `invoice_print.php`.

3) Compras
- Registrar compra -> `purchases` + `purchase_items` y ajuste de stock.

4) Reportes admin
- Filtro + paginación -> `api/sales_list.php` devuelve `meta` con totales y páginas.

## Moneda y formato

- `settings`: `currency_symbol` y `currency_position` (left/right).
- PHP: `money(1234.5)` -> "$ 1,234.50" (según configuración).
- JS: `fmtCurrency(1234.5)` usa `toLocaleString('en-US')` y aplica símbolo/posición.

## Despliegue rápido (XAMPP)

1. Crear BD ejecutando `schema.sql` (phpMyAdmin o consola).
2. Configurar conexión en `config.php`.
3. Acceder a `/public/` y crear usuario admin si es necesario (`create_admin.php`).

## Copias de seguridad

- Exportar BD desde phpMyAdmin.
- Respaldar carpeta `uploads/` si se usa logo u otros archivos.

## Solución de problemas

- La hamburguesa del sidebar no aparece en móvil: limpiar caché, verificar CSS `assets/css/style.css` (regla `.sidebar-toggle`).
- Errores JSON en fetch: revisar `safeFetchJson` y cabeceras `X-Requested-With`.
- Columnas que no coinciden: verificar que `clients.document` existe y que `sales.invoice_id` y `invoices` están creados (aplicar `schema.sql`).

## Licencia

Uso interno/educativo. Personaliza según tus necesidades.
