# Sistema de Inventario - Especificaciones para Aplicación de Escritorio con Electron

## 📋 Descripción General del Proyecto

Sistema integral de gestión de inventario, punto de venta (POS), facturación, clientes, proveedores, compras, gastos y reportes diseñado para pequeñas y medianas empresas. El sistema actual está desarrollado en PHP/MySQL y debe ser replicado como **aplicación de escritorio multiplataforma usando Electron + SQLite**.

**Framework objetivo:** Electron (HTML/CSS/JavaScript)  
**Base de datos:** SQLite  
**Arquitectura:** Cliente de escritorio con interfaz web moderna

---

## 🎯 Objetivos del Sistema

1. **Gestión completa de inventario** con control de stock mínimo, categorías y proveedores
2. **Punto de Venta (POS)** intuitivo y rápido para ventas diarias
3. **Sistema de facturación** con generación de PDFs e impresión
4. **Control de gastos/egresos** con límites por rol
5. **Cierre de caja** con arqueo detallado por método de pago
6. **Reportes y estadísticas** en tiempo real
7. **Control de usuarios y permisos** basado en roles (Admin/Vendedor)
8. **Interfaz moderna y responsive** con tema dinámico basado en logo de empresa
9. **Auditoría completa** de todas las acciones del sistema

---

## 🗄️ Modelo de Base de Datos (SQLite)

### Tablas Principales

#### 1. **roles**
```sql
CREATE TABLE roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    description VARCHAR(255)
);
```

**Roles del sistema:**
- `admin`: Acceso total al sistema
- `seller`: Vendedor con permisos limitados (POS, productos en lectura, clientes, gastos limitados)

---

#### 2. **users**
```sql
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,  -- Hash bcrypt
    role_id INTEGER NOT NULL REFERENCES roles(id),
    full_name VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);
```

**Funcionalidades:**
- Autenticación segura con hash bcrypt
- Sistema de recuperación de contraseña (tokens temporales)
- Último inicio de sesión
- Estado activo/inactivo

---

#### 3. **clients** (Clientes)
```sql
CREATE TABLE clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(150) NOT NULL,
    document VARCHAR(20) UNIQUE,  -- RTN, DNI, etc.
    phone VARCHAR(50),
    email VARCHAR(150),
    address VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Funcionalidades:**
- Búsqueda inteligente por nombre/documento/teléfono
- Autocompletado en POS
- Vinculación con facturas
- Historial de compras

---

#### 4. **suppliers** (Proveedores)
```sql
CREATE TABLE suppliers (
    id INTEGER PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(150),
    phone VARCHAR(50),
    email VARCHAR(150),
    address VARCHAR(255)
);
```

---

#### 5. **categories** (Categorías de Productos)
```sql
CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description VARCHAR(255)
);
```

---

#### 6. **products** (Productos)
```sql
CREATE TABLE products (
    id INTEGER PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    supplier_id INTEGER REFERENCES suppliers(id) ON DELETE SET NULL,
    description TEXT,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,  -- Precio de venta (incluye impuesto)
    cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,   -- Costo de compra
    stock INTEGER NOT NULL DEFAULT 0,
    stock_min INTEGER NOT NULL DEFAULT 0,       -- Stock mínimo (alerta)
    barcode VARCHAR(100),
    image VARCHAR(255),                          -- Ruta de imagen del producto
    is_active BOOLEAN DEFAULT TRUE
);
```

**Funcionalidades:**
- Búsqueda por código, nombre o barcode
- Cálculo automático de precio con margen de ganancia
- Alertas de stock bajo
- Imágenes de productos
- Códigos de barras

---

#### 7. **purchases** (Compras/Entradas de Inventario)
```sql
CREATE TABLE purchases (
    id INTEGER PRIMARY KEY,
    supplier_id INTEGER REFERENCES suppliers(id) ON DELETE SET NULL,
    user_id INTEGER NOT NULL REFERENCES users(id),
    invoice_number VARCHAR(100),
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT
);
```

---

#### 8. **purchase_items** (Detalle de Compras)
```sql
CREATE TABLE purchase_items (
    id INTEGER PRIMARY KEY,
    purchase_id INTEGER NOT NULL REFERENCES purchases(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id),
    quantity INTEGER NOT NULL DEFAULT 0,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00
);
```

**Funcionalidades:**
- Al registrar compra, incrementa stock automáticamente
- Actualiza costo del producto

---

#### 9. **sales** (Ventas)
```sql
CREATE TABLE sales (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    customer_name VARCHAR(150) DEFAULT 'Cliente',
    customer_document VARCHAR(100),
    invoice_id INTEGER REFERENCES invoices(id) ON DELETE SET NULL,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax DECIMAL(12,2) NOT NULL DEFAULT 0.00,        -- Solo informativo
    discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) DEFAULT 'Efectivo',  -- Efectivo, Tarjeta, Transferencia
    amount_received DECIMAL(12,2),                  -- Monto recibido
    change_amount DECIMAL(12,2),                    -- Cambio devuelto
    status VARCHAR(50) DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Métodos de pago:**
- Efectivo
- Tarjeta
- Transferencia

---

#### 10. **sale_items** (Detalle de Ventas)
```sql
CREATE TABLE sale_items (
    id INTEGER PRIMARY KEY,
    sale_id INTEGER NOT NULL REFERENCES sales(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id),
    quantity INTEGER NOT NULL DEFAULT 0,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,  -- Costo para calcular ganancia
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00, -- Precio de venta
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00
);
```

**Funcionalidades:**
- Reduce stock automáticamente al vender
- Calcula ganancia: (unit_price - unit_cost) * quantity

---

#### 11. **invoices** (Facturas)
```sql
CREATE TABLE invoices (
    id INTEGER PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    sale_id INTEGER NOT NULL REFERENCES sales(id),
    client_id INTEGER NOT NULL REFERENCES clients(id),
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP NOT NULL
);
```

**Funcionalidades:**
- Genera PDF con formato profesional
- Incluye logo de empresa
- Numeración secuencial automática
- Solo se genera si el cliente está registrado

---

#### 12. **expenses** (Gastos/Egresos)
```sql
CREATE TABLE expenses (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    category VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'Efectivo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Restricciones por rol:**
- **Vendedor**: Máximo 1 gasto por día
- **Admin**: Sin límites

**Categorías comunes:**
- Transporte
- Alimentación
- Servicios
- Mantenimiento
- Otros

---

#### 13. **cash_closures** (Cierres de Caja)
```sql
CREATE TABLE cash_closures (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    date DATE NOT NULL,
    initial_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cash_sales DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    card_sales DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    transfer_sales DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_sales DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_expenses DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    expected_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    actual_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    difference DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(date, user_id)
);
```

**Funcionalidades:**
- Cálculo automático de ventas por método de pago
- Detección de diferencias (faltantes/sobrantes)
- Generación de PDF del arqueo
- Un cierre por usuario por día

---

#### 14. **settings** (Configuración del Sistema)
```sql
CREATE TABLE settings (
    id INTEGER PRIMARY KEY,
    key VARCHAR(100) UNIQUE NOT NULL,
    value TEXT
);
```

**Configuraciones disponibles:**
- `company_name`: Nombre de la empresa
- `company_address`: Dirección
- `company_phone`: Teléfono
- `company_email`: Email
- `company_logo`: Ruta del logo
- `tax_percent`: Porcentaje de impuesto (ej: 15%)
- `currency_symbol`: Símbolo de moneda ($, €, L, etc.)
- `currency_position`: Posición del símbolo ('left' o 'right')
- `profit_margin_percent`: Margen de ganancia por defecto (ej: 30%)

---

#### 15. **activity_logs** (Auditoría)
```sql
CREATE TABLE activity_logs (
    id INTEGER PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip VARCHAR(45),
    level VARCHAR(20) DEFAULT 'info',  -- info, warning, error
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Acciones registradas:**
- Login/Logout
- CRUD de productos, clientes, usuarios, etc.
- Ventas y compras
- Cambios de configuración
- Gastos y cierres de caja

---

#### 16. **password_resets** (Recuperación de Contraseña)
```sql
CREATE TABLE password_resets (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token VARCHAR(128) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Funcionalidad:**
- Tokens con expiración de 1 hora
- Envío por email (configurable)

---

## 🎨 Especificaciones de Interfaz de Usuario

### Diseño General

#### Layout Principal
- **Sidebar izquierdo fijo** (250px de ancho)
  - Logo de empresa en la parte superior
  - Menú de navegación vertical
  - Color de fondo dinámico extraído del logo
  - Responsive: se oculta en pantallas <992px con botón hamburguesa
  
- **Área de contenido principal**
  - Barra superior con título de página y usuario actual
  - Contenido adaptable al ancho
  - Fondo suave (10% de opacidad del color del logo)

#### Paleta de Colores Dinámica
El sistema extrae automáticamente el color dominante del logo de empresa y lo aplica a:
- **Color primario**: Botones, enlaces activos, elementos interactivos
- **Color primario suave (10% opacidad)**: Fondo del body, inputs de fecha, selects
- **Texto sobre color primario**: Calcula automáticamente (blanco o negro) según luminosidad

**Algoritmo de extracción de color:**
```
1. Redimensionar logo a 32x32px
2. Obtener datos de píxeles
3. Filtrar píxeles con baja saturación (<25%)
4. Filtrar valores extremos (muy claros >98% o muy oscuros <8%)
5. Agrupar colores en bins de 8x8x8 (RGB)
6. Encontrar el bin con mayor frecuencia
7. Calcular promedio RGB del bin dominante
8. Calcular color de texto según luminosidad YIQ
```

#### Tipografía
- **Fuente principal**: Inter, system-ui, -apple-system, 'Segoe UI', Roboto
- **Tamaños**: 
  - Títulos H1: 1.5rem
  - Títulos H2: 1.2rem
  - Texto normal: 14px
  - Texto pequeño: 12px

#### Componentes Estilizados

**Botones:**
- Fondo: Color del logo
- Texto: Color calculado (blanco/negro)
- Border-radius: 6px
- Padding: 8px 12px
- Hover: Opacidad 90%
- Disabled: Opacidad 60%

**Inputs de texto:**
- Border: 1px solid #ddd
- Border-radius: 6px
- Padding: 8px 10px
- Focus: Border color del logo + sombra suave

**Selects:**
- Fondo: Color del logo al 10% de opacidad
- Border: Color del logo
- Focus: Sombra con color del logo al 10%
- Hover: Border más intenso

**Inputs de fecha/hora:**
- Fondo: Color del logo al 10% de opacidad
- Border: Color del logo
- Focus: Sombra con color del logo al 10%
- Hover: Border más intenso

**Tablas:**
- Header sticky: Se mantiene visible al hacer scroll
- Filas alternadas: Hover con color del logo al 10%
- Bordes sutiles: #eee
- Padding: 8px 10px

**Modales:**
- Fondo oscuro semitransparente: rgba(0,0,0,0.4)
- Contenido centrado con animación de entrada
- Border-radius: 12px
- Sombra profunda: 0 8px 24px rgba(0,0,0,0.2)

---

## 📱 Módulos del Sistema

### 1. **Dashboard (Inicio)**

**Ruta**: `/` o `/index`

**Elementos visuales:**
- **4 tarjetas superiores** con estadísticas del día:
  - Productos vendidos (cantidad)
  - Ganancia del día
  - Productos con stock bajo (alerta)

- **Gráfico de ventas** de los últimos 7 días (gráfico de barras/líneas)
- **Lista de productos con stock bajo** (tabla compacta)
- **Últimas 5 ventas** realizadas

**Permisos:**
- Admin: Ve todas las estadísticas
- Vendedor: Ve solo sus propias ventas

---

### 2. **Punto de Venta (POS)**

**Ruta**: `/pos` o `/sales_pos`

**Diseño específico:**
Layout optimizado para velocidad:
- **Barra superior de búsqueda** (40% de altura)
  - Campo de búsqueda de productos (autocompletado)
  - Campo de cliente (autocompletado de clientes registrados)
  - Campo RTN/DNI del cliente

- **Carrito de productos** (60% de altura)
  - Tabla con productos agregados
  - Columnas: Producto, Precio unitario, Cantidad (editable), Subtotal, Eliminar
  - Totales en la parte inferior:
    - Subtotal
    - Impuesto (solo informativo, ya está incluido en precios)
    - **TOTAL** (destacado, tamaño grande)

- **Botones de acción** (parte inferior):
  - 🗑️ Limpiar carrito
  - 📄 Facturar (solo si cliente registrado)
  - 💰 Cobrar (botón principal, grande)

**Modal de Pago:**
- Aparece al hacer clic en "Cobrar"
- Total a pagar (grande, destacado)
- Select de método de pago:
  - Efectivo
  - Tarjeta
  - Transferencia
- Input de monto recibido (prefill con total)
- Cálculo automático de cambio
- Botones:
  - Cancelar
  - Confirmar Venta (Enter)

**Funcionalidades:**
- **Búsqueda de productos**:
  - Por código, nombre o barcode
  - Resultados en dropdown con:
    - Imagen del producto (miniatura)
    - Nombre
    - Código y stock
    - Precio
  - Enter para agregar primer resultado
  - Click para agregar producto específico

- **Autocompletado de clientes**:
  - Búsqueda por nombre, RTN o teléfono
  - Muestra: Nombre, RTN, Teléfono
  - Al seleccionar, auto-rellena campos

- **Gestión del carrito**:
  - Agregar producto: Cantidad inicial = 1
  - Si producto ya existe: incrementa cantidad
  - Editar cantidad: Input numérico inline
  - Eliminar producto: Botón × con confirmación
  - Persistencia en localStorage (por usuario)

- **Cálculo de impuestos**:
  - Los precios YA incluyen el impuesto
  - El impuesto se muestra solo como información (desglose)
  - Fórmula: 
    - Base imponible = Subtotal / (1 + tasa_impuesto)
    - Impuesto = Subtotal - Base imponible
    - Total = Subtotal (no se suma nada)

- **Métodos de pago**:
  - Efectivo: Calcula cambio automáticamente
  - Tarjeta/Transferencia: No requiere cambio
  - Se guarda en localStorage para siguiente venta

- **Generación de ticket**:
  - Abre ventana nueva con ticket de venta
  - Auto-impresión al cargar
  - Incluye:  datos de empresa, productos, totales, método de pago, cambio

- **Facturación**:
  - Solo si cliente está registrado en la BD
  - Genera número de factura automático
  - Crea PDF profesional
  - Vincula venta con factura

**Persistencia:**
- El carrito se guarda en localStorage
- El cliente seleccionado se guarda en localStorage
- El método de pago se guarda en localStorage
- Se limpia al completar venta

---

### 3. **Productos**

**Ruta**: `/products`

**Vista de lista:**
- Tabla paginada con:
  - Imagen (miniatura)
  - Código
  - Nombre
  - Categoría
  - Precio de venta
  - Stock
  - Estado (Activo/Inactivo)
  - Acciones (Editar, Ver)

- **Filtros superiores**:
  - Búsqueda por nombre/código
  - Filtro por categoría
  - Filtro por estado
  - Filtro por stock bajo

- **Botón**: + Nuevo Producto

**Formulario de producto:**
- Código (único, requerido)
- Nombre (requerido)
- Categoría (select)
- Proveedor (select)
- Descripción (textarea)
- Costo (decimal)
- Margen de ganancia (%) - Calcula precio automáticamente
- Precio de venta (decimal, editable)
- Stock actual (entero)
- Stock mínimo (entero)
- Código de barras
- Imagen (upload)
- Estado (activo/inactivo)

**Cálculo automático de precio:**
```
Precio sin impuesto = Costo + (Costo × Margen%)
Precio con impuesto = Precio sin impuesto × (1 + Tasa impuesto)
```

**Permisos:**
- Admin: CRUD completo
- Vendedor: Solo lectura

---

### 4. **Clientes**

**Ruta**: `/clients`

**Vista de lista:**
- Tabla con:
  - Nombre
  - Documento (RTN/DNI)
  - Teléfono
  - Email
  - Acciones (Editar, Ver historial)

- Búsqueda por nombre/documento/teléfono
- Botón: + Nuevo Cliente

**Formulario:**
- Nombre (requerido)
- Documento (RTN/DNI, único)
- Teléfono
- Email
- Dirección

**Vista de historial:**
- Todas las compras del cliente
- Total gastado
- Última compra

**Permisos:**
- Admin: CRUD completo
- Vendedor: CRUD (sin eliminar)

---

### 5. **Categorías**

**Ruta**: `/categories`

**Vista simple:**
- Lista de categorías con contador de productos
- CRUD básico (modal)
- Campos: Nombre, Descripción

**Permisos:**
- Solo Admin

---

### 6. **Proveedores**

**Ruta**: `/suppliers`

**Vista de lista:**
- Tabla con: Nombre, Contacto, Teléfono, Email, Productos asociados
- CRUD estándar

**Formulario:**
- Nombre empresa
- Nombre de contacto
- Teléfono
- Email
- Dirección

**Permisos:**
- Solo Admin

---

### 7. **Compras**

**Ruta**: `/purchases`

**Vista de lista:**
- Tabla con:
  - Número de factura
  - Proveedor
  - Total
  - Fecha
  - Usuario que registró
  - Acciones (Ver, Imprimir recibo)

- Filtros: Fecha, Proveedor
- Botón: + Nueva Compra

**Formulario de compra:**
- Proveedor (select)
- Número de factura
- **Tabla dinámica de productos**:
  - Buscar y agregar productos
  - Columnas: Producto, Cantidad, Costo unitario, Subtotal
  - Total calculado automáticamente
- Notas

**Funcionalidad:**
- Al guardar, incrementa stock de productos
- Actualiza costo del producto
- Genera recibo imprimible

**Permisos:**
- Solo Admin

---

### 8. **Gastos/Egresos**

**Ruta**: `/expenses`

**Vista de lista:**
- Tabla con:
  - Fecha
  - Categoría
  - Descripción
  - Monto
  - Método de pago
  - Usuario
  - Acciones (Ver, Editar si mismo día)

- Filtros: Fecha, Categoría, Usuario
- Total de gastos del período
- Botón: + Nuevo Gasto

**Formulario:**
- Categoría (select o texto libre)
- Descripción (textarea, requerido)
- Monto (decimal, requerido)
- Método de pago (Efectivo, Tarjeta, Transferencia)

**Restricciones:**
- **Vendedor**: Máximo 1 gasto por día
- **Admin**: Sin límites
- Solo editable el mismo día de creación

**Permisos:**
- Admin: CRUD completo, ve todos los gastos
- Vendedor: Crear (1/día), ver solo los propios

---

### 9. **Cierre de Caja**

**Ruta**: `/cash_closure`

**Vista de lista:**
- Tabla con:
  - Fecha
  - Usuario
  - Total ventas
  - Total gastos
  - Efectivo esperado
  - Efectivo real
  - Diferencia (resaltado si hay faltante/sobrante)
  - Acciones (Ver, Imprimir)

- Filtro por fecha
- Botón: + Nuevo Cierre

**Formulario de cierre:**
- Fecha (hoy por defecto, no editable si ya existe cierre)
- Efectivo inicial en caja
- **Cálculos automáticos** (solo lectura):
  - Ventas en efectivo
  - Ventas con tarjeta
  - Ventas por transferencia
  - Total de ventas
  - Total de gastos
  - Efectivo esperado = Inicial + Ventas efectivo - Gastos efectivo
- **Efectivo real** (input, lo que realmente hay en caja)
- **Diferencia** = Real - Esperado (resaltado si ≠ 0)
- Notas (explicación de diferencias)

**Validación:**
- Solo 1 cierre por usuario por día
- No permite cerrar días futuros

**PDF generado:**
- Logo de empresa
- Fecha y hora
- Desglose de ventas por método de pago
- Detalle de gastos del día
- Cálculos de esperado vs real
- Diferencia resaltada
- Notas

**Permisos:**
- Admin: CRUD completo, ve todos los cierres
- Vendedor: Solo sus propios cierres

---

### 10. **Facturas**

**Ruta**: `/invoices`

**Vista de lista:**
- Tabla con:
  - Número de factura
  - Cliente
  - Total
  - Fecha
  - Vendedor
  - Acciones (Ver, Imprimir, Descargar PDF)

- **Filtros**:
  - Cliente (text search)
  - Vendedor (solo para admin)
  - Rango de fechas

- **Sección inferior**: Tabla de ventas
  - Muestra todas las ventas (con y sin factura)
  - Botón para generar factura si venta no la tiene

**Permisos:**
- Admin: Ve todas las facturas
- Vendedor: Solo sus propias facturas (título: "Mis facturas")

**PDF de factura:**
- Formato profesional
- Logo de empresa
- Datos de empresa (nombre, dirección, teléfono, email)
- Número de factura
- Fecha y hora
- Datos del cliente
- Tabla de productos con columnas: Cantidad, Descripción, Precio unitario, Subtotal
- Subtotal
- Impuesto (desglosado)
- Total
- Método de pago
- Firma/Sello

---

### 11. **Reportes**

**Ruta**: `/reports`

**Tipos de reportes:**

#### A. Reporte de Ventas
- Filtros: Fecha inicio, Fecha fin, Vendedor, Cliente
- Muestra:
  - Total de ventas
  - Número de transacciones
  - Ticket promedio
  - Gráfico de ventas por día
  - Tabla detallada de ventas
  - Desglose por método de pago
- Exportar a PDF/Excel

#### B. Reporte de Productos Vendidos
- Filtros: Fecha inicio, Fecha fin, Categoría
- Muestra:
  - Productos más vendidos (cantidad)
  - Productos con mayor ganancia (dinero)
  - Tabla con: Producto, Cantidad vendida, Total vendido, Ganancia
- Exportar a PDF/Excel

#### C. Reporte de Inventario
- Filtros: Categoría, Stock bajo
- Muestra:
  - Valor total del inventario (costo)
  - Valor total del inventario (precio venta)
  - Ganancia potencial
  - Tabla con: Código, Producto, Stock, Costo unitario, Valor total
  - Productos con stock bajo (alertas)
- Exportar a PDF/Excel

#### D. Reporte de Compras
- Filtros: Fecha inicio, Fecha fin, Proveedor
- Muestra:
  - Total de compras
  - Número de compras
  - Tabla detallada
- Exportar a PDF/Excel

#### E. Reporte de Gastos
- Filtros: Fecha inicio, Fecha fin, Categoría, Usuario
- Muestra:
  - Total de gastos
  - Desglose por categoría (gráfico de pastel)
  - Tabla detallada
- Exportar a PDF/Excel

#### F. Reporte de Ganancias
- Filtros: Fecha inicio, Fecha fin
- Muestra:
  - Total de ventas
  - Total de costo de lo vendido
  - **Ganancia bruta**
  - Total de gastos
  - **Ganancia neta**
  - Margen de ganancia %
  - Gráfico de evolución

**Permisos:**
- Solo Admin

---

### 12. **Usuarios**

**Ruta**: `/users`

**Vista de lista:**
- Tabla con:
  - Usuario
  - Nombre completo
  - Email
  - Rol
  - Estado (Activo/Inactivo)
  - Último login
  - Acciones (Editar, Cambiar estado)

- Botón: + Nuevo Usuario

**Formulario:**
- Username (único)
- Email (único)
- Contraseña (hash bcrypt)
- Nombre completo
- Rol (Admin/Vendedor)
- Estado (Activo/Inactivo)

**Permisos:**
- Solo Admin

---

### 13. **Configuración**

**Ruta**: `/settings`

**Pestañas:**

#### Datos de Empresa
- Nombre
- Dirección
- Teléfono
- Email
- Logo (upload de imagen)
  - Al cambiar logo, extrae color dominante automáticamente
  - Aplica nuevo tema en tiempo real

#### Sistema
- Porcentaje de impuesto (ej: 15%)
- Símbolo de moneda (ej: $, €, L)
- Posición de moneda (Izquierda/Derecha)
- Margen de ganancia por defecto (%)

#### Mi Cuenta
- Cambiar contraseña
- Actualizar email

**Permisos:**
- Admin: Acceso completo
- Vendedor: Solo "Mi Cuenta"

---

### 14. **Auditoría/Logs**

**Ruta**: `/logs` (opcional, solo admin)

**Vista de lista:**
- Tabla filtrable por:
  - Usuario
  - Acción
  - Nivel (info/warning/error)
  - Fecha
- Muestra: Fecha/hora, Usuario, Acción, Detalles, IP

---

## 🔐 Sistema de Permisos

### Matriz de Permisos por Rol

| Módulo               | Admin                    | Vendedor                 |
|----------------------|--------------------------|--------------------------|
| Dashboard            | ✅ Todas las ventas      | ✅ Solo sus ventas       |
| POS                  | ✅ Acceso completo       | ✅ Acceso completo       |
| Productos            | ✅ CRUD completo         | ✅ Solo lectura          |
| Clientes             | ✅ CRUD completo         | ✅ CRUD (sin eliminar)   |
| Categorías           | ✅ CRUD completo         | ❌ Sin acceso            |
| Proveedores          | ✅ CRUD completo         | ❌ Sin acceso            |
| Compras              | ✅ CRUD completo         | ❌ Sin acceso            |
| Gastos               | ✅ CRUD completo         | ✅ Crear (1/día), ver propios |
| Cierre de Caja       | ✅ Ver todos             | ✅ Solo propios          |
| Facturas             | ✅ Ver todas             | ✅ Solo propias          |
| Reportes             | ✅ Acceso completo       | ❌ Sin acceso            |
| Usuarios             | ✅ CRUD completo         | ❌ Sin acceso            |
| Configuración        | ✅ Acceso completo       | ✅ Solo "Mi Cuenta"      |
| Logs                 | ✅ Acceso completo       | ❌ Sin acceso            |

---

## 🎯 Funcionalidades Especiales

### 1. **Tema Dinámico Basado en Logo**

Cuando se sube un logo de empresa:
1. Se extrae el color dominante usando el algoritmo descrito
2. Se genera una paleta:
   - Color primario (hex)
   - Color de texto sobre primario (blanco/negro según luminosidad)
   - Color primario suave (rgba con 10% opacidad)
3. Se aplica inmediatamente a:
   - Botones
   - Sidebar
   - Enlaces activos
   - Fondo del body
   - Bordes de inputs/selects/fechas
   - Sombras al hacer focus
4. Se guarda en configuración para persistencia

### 2. **Búsqueda Inteligente**

En POS y otros módulos:
- Búsqueda en tiempo real (después de 2 caracteres)
- Búsqueda por múltiples campos (nombre, código, barcode)
- Resultados con imágenes
- Navegación con teclado
- Enter para seleccionar primer resultado

### 3. **Cálculo Automático de Precios**

Al crear/editar producto:
- Input de costo
- Input de margen de ganancia (%)
- **Cálculo automático**: Precio = Costo × (1 + Margen%) × (1 + Impuesto%)
- Precio editable manualmente si se desea

### 4. **Persistencia del Carrito POS**

- Carrito se guarda en localStorage por usuario
- Si cierras la aplicación, el carrito persiste
- Cliente seleccionado también persiste
- Método de pago preferido persiste
- Se limpia al completar venta

### 5. **Generación de PDFs**

PDFs profesionales para:
- Tickets de venta (formato pequeño 80mm)
- Facturas (formato carta)
- Recibos de compra
- Cierre de caja
- Reportes

**Características:**
- Logo de empresa
- Formato responsive
- Auto-impresión al generar (configurable)
- Descarga automática

### 6. **Validaciones en Tiempo Real**

- Stock insuficiente al vender
- Códigos duplicados
- Emails/documentos únicos
- Fechas inválidas
- Montos negativos

### 7. **Notificaciones**

Sistema de alertas para:
- Productos con stock bajo
- Ventas exitosas
- Errores en operaciones
- Cierre de caja con diferencias

### 8. **Responsive Design**

- Desktop: Sidebar visible, tablas completas
- Tablet: Sidebar colapsable
- Mobile: Sidebar oculto con botón hamburguesa, tablas con scroll horizontal

---

## 🔧 Requerimientos Técnicos para Electron

### Stack Tecnológico

**Framework Principal:**
- **Electron** v27+ (aplicación de escritorio multiplataforma)
- **Node.js** v18+ (runtime de JavaScript)

**Frontend:**
- **HTML5** con semántica moderna
- **CSS3** con Flexbox/Grid
- **JavaScript ES6+** con módulos
- **Bootstrap 5** o **Tailwind CSS** para estilos base
- **Bootstrap Icons** para iconografía

**Base de Datos:**
- **SQLite** (base de datos embebida)
- **better-sqlite3** (driver Node.js de alto rendimiento)

**Librerías Principales:**
- **Chart.js** para gráficos de reportes
- **jsPDF** + **html2canvas** para generación de PDFs
- **bcrypt** para hash de contraseñas
- **date-fns** para manejo de fechas
- **uuid** para generación de IDs únicos

**Herramientas de Desarrollo:**
- **electron-builder** para empaquetado
- **electron-reload** para recarga en desarrollo
- **nodemon** para desarrollo del backend

### Estructura de Proyecto Sugerida

```
inventory-app/
├── main.py                      # Punto de entrada
├── requirements.txt             # Dependencias
├── config.py                    # Configuración global
├── database/
│   ├── __init__.py
│   ├── connection.py            # Conexión a DuckDB
│   ├── schema.sql               # Script de creación de tablas
│   ├── migrations.py            # Sistema de migraciones
│   └── models.py                # Modelos/ORM (opcional)
├── ui/
│   ├── __init__.py
│   ├── main_window.py           # Ventana principal con sidebar
│   ├── login_window.py          # Ventana de login
│   ├── modules/
│   │   ├── __init__.py
│   │   ├── dashboard.py
│   │   ├── pos.py
│   │   ├── products.py
│   │   ├── clients.py
│   │   ├── categories.py
│   │   ├── suppliers.py
│   │   ├── purchases.py
│   │   ├── expenses.py
│   │   ├── cash_closure.py
│   │   ├── invoices.py
│   │   ├── reports.py
│   │   ├── users.py
│   │   └── settings.py
│   ├── components/
│   │   ├── __init__.py
│   │   ├── sidebar.py           # Componente de sidebar
│   │   ├── table_widget.py      # Tabla reutilizable
│   │   ├── search_box.py        # Búsqueda con autocompletado
│   │   ├── modal.py             # Modales genéricos
│   │   └── theme.py             # Gestión de tema dinámico
│   └── resources/
│       ├── styles.qss           # Estilos Qt (si usas PyQt)
│       └── icons/               # Iconos
├── services/
│   ├── __init__.py
│   ├── auth.py                  # Autenticación
│   ├── permissions.py           # Sistema de permisos
│   ├── pdf_generator.py         # Generación de PDFs
│   ├── color_extractor.py       # Extracción de color del logo
│   ├── calculator.py            # Cálculos (impuestos, precios, etc.)
│   └── logger.py                # Sistema de logs
├── utils/
│   ├── __init__.py
│   ├── validators.py            # Validaciones
│   ├── formatters.py            # Formateadores (moneda, fecha)
│   └── helpers.py               # Utilidades generales
├── data/
│   └── inventory.duckdb         # Base de datos DuckDB
├── uploads/
│   ├── products/                # Imágenes de productos
│   └── company/                 # Logo de empresa
└── reports/                     # PDFs generados
```

### Dependencias (requirements.txt)

```
PyQt6>=6.6.0
duckdb>=0.9.0
bcrypt>=4.1.0
Pillow>=10.0.0
reportlab>=4.0.0
matplotlib>=3.8.0
python-dateutil>=2.8.0
```

---

## 📊 Cálculos y Fórmulas Importantes

### 1. Precio de Venta
```python
# Precio sin impuesto
precio_sin_impuesto = costo * (1 + margen_ganancia / 100)

# Precio con impuesto (precio final)
precio_venta = precio_sin_impuesto * (1 + tasa_impuesto / 100)
```

### 2. Desglose de Impuesto (en venta)
```python
# El precio YA incluye el impuesto
# Para desglosar:
base_imponible = total / (1 + tasa_impuesto / 100)
impuesto = total - base_imponible
```

### 3. Ganancia por Producto
```python
ganancia_unitaria = precio_venta - costo
ganancia_total = ganancia_unitaria * cantidad_vendida
```

### 4. Cierre de Caja
```python
# Efectivo esperado
efectivo_esperado = efectivo_inicial + ventas_efectivo - gastos_efectivo

# Diferencia
diferencia = efectivo_real - efectivo_esperado
# Si > 0: Sobrante
# Si < 0: Faltante
```

### 5. Color Dominante (Algoritmo)
```python
from PIL import Image
import numpy as np

def extract_dominant_color(image_path):
    img = Image.open(image_path).convert('RGB')
    img = img.resize((32, 32), Image.Resampling.LANCZOS)
    pixels = np.array(img)
    
    bins = {}
    sums = {}
    
    for row in pixels:
        for r, g, b in row:
            # Filtrar baja saturación
            max_c = max(r, g, b)
            min_c = min(r, g, b)
            delta = max_c - min_c
            sat = 0 if max_c == 0 else delta / max_c
            val = max_c / 255
            
            if sat < 0.25 or val > 0.98 or val < 0.08:
                continue
            
            # Cuantizar a bins 8x8x8
            qr, qg, qb = r >> 5, g >> 5, b >> 5
            key = (qr, qg, qb)
            
            bins[key] = bins.get(key, 0) + 1
            if key not in sums:
                sums[key] = [0, 0, 0]
            sums[key][0] += r
            sums[key][1] += g
            sums[key][2] += b
    
    if not bins:
        return "#1f2937"  # Color por defecto
    
    # Bin más frecuente
    best_key = max(bins, key=bins.get)
    count = bins[best_key]
    
    # Promedio del bin
    r = round(sums[best_key][0] / count)
    g = round(sums[best_key][1] / count)
    b = round(sums[best_key][2] / count)
    
    # Calcular color de texto (YIQ)
    yiq = (r * 299 + g * 587 + b * 114) / 1000
    text_color = "#111111" if yiq >= 150 else "#ffffff"
    
    hex_color = f"#{r:02x}{g:02x}{b:02x}"
    
    return {
        'primary': hex_color,
        'text': text_color,
        'soft': f"rgba({r},{g},{b},0.10)"
    }
```

### 6. Formato de Moneda
```python
def format_currency(amount, symbol='$', position='left'):
    formatted = f"{amount:,.2f}"
    if position == 'right':
        return f"{formatted} {symbol}"
    else:
        return f"{symbol}{formatted}"
```

---

## 🔒 Seguridad

### 1. Contraseñas
- Hash con **bcrypt** (cost factor 12)
- Nunca almacenar en texto plano
- Sistema de recuperación con tokens temporales (1 hora)

### 2. Sesiones
- Almacenar solo `user_id`, `username`, `role_name` en sesión
- Timeout de inactividad (opcional)
- Logout automático al cerrar aplicación

### 3. Validaciones
- Validar todos los inputs antes de insertar en BD
- Prevenir inyección SQL (usar parámetros preparados)
- Validar permisos en cada acción

### 4. Auditoría
- Registrar todas las acciones importantes
- Incluir usuario, acción, fecha/hora, IP (si aplica)

---

## 📈 Mejoras Opcionales

1. **Backup automático** de base de datos
2. **Exportación a Excel** de reportes
3. **Impresión directa** a impresora térmica (tickets)
4. **Lector de código de barras** USB
5. **Múltiples cajas** (para negocios con varios POS)
6. **Sistema de descuentos** y promociones
7. **Inventario multi-almacén**
8. **Cotizaciones** (pre-ventas)
9. **Cuentas por cobrar** (ventas a crédito)
10. **Integración con balanza** para productos por peso

---

## 🎬 Flujos de Trabajo Principales

### Flujo 1: Venta en POS
```
1. Vendedor hace login
2. Abre módulo POS
3. Busca productos (por código/nombre/barcode)
4. Agrega productos al carrito
5. Edita cantidades si necesario
6. (Opcional) Selecciona cliente registrado
7. Click en "Cobrar"
8. Modal de pago aparece
9. Selecciona método de pago
10. Ingresa monto recibido (si es efectivo)
11. Sistema calcula cambio
12. Click en "Confirmar Venta"
13. Se crea registro de venta
14. Se reduce stock automáticamente
15. Se genera ticket (PDF)
16. Ticket se imprime automáticamente
17. Carrito se limpia
```

### Flujo 2: Compra de Inventario
```
1. Admin hace login
2. Abre módulo Compras
3. Click en "Nueva Compra"
4. Selecciona proveedor
5. Ingresa número de factura
6. Busca y agrega productos
7. Para cada producto ingresa:
   - Cantidad
   - Costo unitario
8. Sistema calcula total automáticamente
9. Agrega notas (opcional)
10. Click en "Guardar"
11. Se crea registro de compra
12. Se incrementa stock automáticamente
13. Se actualiza costo de productos
14. Se genera recibo imprimible
```

### Flujo 3: Cierre de Caja
```
1. Usuario (admin o vendedor) hace login
2. Abre módulo Cierre de Caja
3. Click en "Nuevo Cierre"
4. Sistema muestra fecha actual
5. Usuario ingresa efectivo inicial
6. Sistema calcula automáticamente:
   - Ventas en efectivo del día
   - Ventas con tarjeta del día
   - Ventas por transferencia del día
   - Total de ventas
   - Total de gastos del día
   - Efectivo esperado
7. Usuario cuenta el efectivo real en caja
8. Usuario ingresa efectivo real
9. Sistema calcula diferencia
10. Si hay diferencia, usuario agrega notas explicativas
11. Click en "Guardar Cierre"
12. Se genera PDF del arqueo
13. PDF se imprime/descarga
```

---

## 🎨 Estilos CSS/QSS para PyQt

Si usas PyQt6, aquí un ejemplo de estilos QSS (Qt Style Sheets) para replicar el diseño:

```css
/* Estilos globales */
QWidget {
    font-family: "Segoe UI", Arial, sans-serif;
    font-size: 14px;
    background-color: #f8f9fa;
    color: #212529;
}

/* Botones */
QPushButton {
    background-color: var(--primary);  /* Dinámico */
    color: var(--on-primary);
    border: none;
    border-radius: 6px;
    padding: 8px 12px;
    font-weight: 600;
}

QPushButton:hover {
    opacity: 0.9;
}

QPushButton:disabled {
    opacity: 0.6;
}

/* Inputs */
QLineEdit, QTextEdit, QPlainTextEdit {
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 8px 10px;
    background-color: white;
}

QLineEdit:focus, QTextEdit:focus {
    border-color: var(--primary);
    outline: none;
}

/* ComboBox (Select) */
QComboBox {
    background-color: var(--primary-soft);
    border: 1px solid var(--primary);
    border-radius: 6px;
    padding: 8px 10px;
}

QComboBox:hover {
    border-color: var(--primary);
}

/* Tablas */
QTableWidget {
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    background-color: white;
    gridline-color: #eee;
}

QTableWidget::item {
    padding: 8px 10px;
}

QTableWidget::item:hover {
    background-color: var(--primary-soft);
}

QHeaderView::section {
    background-color: #f8f9fa;
    padding: 8px;
    border: none;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
}

/* Sidebar */
#sidebar {
    background-color: var(--primary);
    width: 250px;
    border-right: 1px solid rgba(0,0,0,0.1);
}

#sidebar QPushButton {
    text-align: left;
    padding: 12px 16px;
    border-radius: 6px;
    background-color: transparent;
    color: var(--on-primary);
}

#sidebar QPushButton:hover {
    background-color: rgba(255,255,255,0.1);
}

#sidebar QPushButton[active="true"] {
    background-color: rgba(255,255,255,0.15);
}
```

---

## 📝 Notas Finales

Este documento describe un sistema completo y funcional de inventario con todas las características implementadas en la versión PHP actual. Al replicarlo en Python:

1. **Prioriza la experiencia de usuario**: La interfaz debe ser rápida, intuitiva y visualmente atractiva
2. **Implementa validaciones robustas**: No confíes en los inputs del usuario
3. **Optimiza las consultas a DuckDB**: Usa índices, consultas preparadas y transacciones
4. **Diseña pensando en escalabilidad**: El sistema debe soportar crecimiento
5. **Documenta tu código**: Facilita mantenimiento futuro
6. **Prueba exhaustivamente**: Cada módulo debe funcionar correctamente

**Funcionalidades críticas a implementar primero:**
1. Login y permisos
2. POS (corazón del sistema)
3. Gestión de productos
4. Reportes básicos
5. Configuración (especialmente tema dinámico)

**Funcionalidades secundarias:**
6. Compras
7. Gastos
8. Cierre de caja
9. Facturas
10. Auditoría

¡Éxito con tu implementación en Python! 🚀
