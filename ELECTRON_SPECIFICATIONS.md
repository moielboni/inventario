# Sistema de Inventario - Especificaciones para Electron + SQLite

## 🎯 **PROMPT COMPLETO PARA IA**

**Desarrolla un sistema completo de inventario y punto de venta usando Electron + SQLite con las siguientes especificaciones:**

---

## 📋 **Resumen Ejecutivo**

Crear una aplicación de escritorio multiplataforma usando **Electron** que replique completamente el sistema PHP existente, con las siguientes características principales:

- ✅ **Aplicación de escritorio nativa** (Windows, Mac, Linux)
- ✅ **Base de datos SQLite embebida** (sin servidor externo)
- ✅ **Interfaz moderna responsive** con tema dinámico
- ✅ **13 módulos funcionales completos**
- ✅ **Sistema de permisos por roles** (Admin/Vendedor)
- ✅ **Punto de venta optimizado** para velocidad
- ✅ **Generación de PDFs profesionales**
- ✅ **Reportes y gráficos avanzados**
- ✅ **Tema automático basado en logo**

---

## 🛠️ **Stack Tecnológico Requerido**

### Framework Base
- **Electron** v27+ 
- **Node.js** v18+
- **better-sqlite3** para SQLite de alto rendimiento

### Frontend
- **HTML5** + **CSS3** moderno
- **JavaScript ES6+** con módulos
- **Bootstrap 5** para componentes base
- **Bootstrap Icons**
- **Chart.js** para gráficos

### Backend (Node.js)
- **bcrypt** para contraseñas
- **jsPDF** + **html2canvas** para PDFs
- **date-fns** para fechas
- **uuid** para IDs únicos

---

## 🏗️ **Estructura de Proyecto**

```
inventory-electron/
├── package.json                 # Dependencias y scripts
├── main.js                      # Proceso principal Electron
├── preload.js                   # IPC seguro
├── src/
│   ├── backend/                 # Lógica de negocio (Node.js)
│   │   ├── database/
│   │   │   ├── connection.js    # SQLite
│   │   │   ├── schema.sql       # Creación de tablas
│   │   │   └── models/          # Modelos de datos
│   │   ├── controllers/         # Controladores API
│   │   ├── services/            # Servicios de negocio
│   │   └── utils/               # Utilidades
│   ├── frontend/                # Interfaz de usuario
│   │   ├── index.html           # App principal
│   │   ├── login.html           # Login
│   │   ├── assets/
│   │   │   ├── css/             # Estilos
│   │   │   ├── js/              # JavaScript frontend
│   │   │   └── images/          # Recursos
│   │   └── pages/               # Páginas HTML
│   └── shared/                  # Código compartido
├── data/                        # Base de datos SQLite
├── uploads/                     # Archivos subidos
└── dist/                        # Build de distribución
```

---

## 🗄️ **Base de Datos SQLite**

### Script de Creación (schema.sql)

```sql
-- Roles del sistema
CREATE TABLE roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    description VARCHAR(255)
);

INSERT INTO roles (name, description) VALUES 
('admin', 'Administrador con todos los permisos'),
('seller', 'Vendedor con permisos limitados');

-- Usuarios
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INTEGER NOT NULL,
    full_name VARCHAR(150),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME,
    is_active BOOLEAN DEFAULT 1,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Clientes
CREATE TABLE clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(150) NOT NULL,
    document VARCHAR(20) UNIQUE,
    phone VARCHAR(50),
    email VARCHAR(150),
    address VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Categorías
CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    description VARCHAR(255)
);

-- Proveedores  
CREATE TABLE suppliers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(150),
    phone VARCHAR(50),
    email VARCHAR(150),
    address VARCHAR(255)
);

-- Productos
CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    category_id INTEGER,
    supplier_id INTEGER,
    description TEXT,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stock INTEGER NOT NULL DEFAULT 0,
    stock_min INTEGER NOT NULL DEFAULT 0,
    barcode VARCHAR(100),
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
);

-- Compras
CREATE TABLE purchases (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    supplier_id INTEGER,
    user_id INTEGER NOT NULL,
    invoice_number VARCHAR(100),
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Items de compra
CREATE TABLE purchase_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    purchase_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 0,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Ventas
CREATE TABLE sales (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    customer_name VARCHAR(150) DEFAULT 'Cliente',
    customer_document VARCHAR(100),
    invoice_id INTEGER,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) DEFAULT 'Efectivo',
    amount_received DECIMAL(12,2),
    change_amount DECIMAL(12,2),
    status VARCHAR(50) DEFAULT 'completed',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (invoice_id) REFERENCES invoices(id)
);

-- Items de venta
CREATE TABLE sale_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sale_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 0,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Facturas
CREATE TABLE invoices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    sale_id INTEGER NOT NULL,
    client_id INTEGER NOT NULL,
    user_id INTEGER,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id),
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Gastos/Egresos
CREATE TABLE expenses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'Efectivo',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Cierres de caja
CREATE TABLE cash_closures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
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
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(date, user_id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Configuración del sistema
CREATE TABLE settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    key VARCHAR(100) UNIQUE NOT NULL,
    value TEXT
);

INSERT INTO settings (key, value) VALUES 
('company_name', 'Mi Empresa'),
('company_address', 'Dirección de la empresa'),
('company_phone', '000-000-000'),
('company_email', 'info@miempresa.com'),
('tax_percent', '15'),
('currency_symbol', '$'),
('currency_position', 'left'),
('profit_margin_percent', '30');

-- Logs de auditoría
CREATE TABLE activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip VARCHAR(45),
    level VARCHAR(20) DEFAULT 'info',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Restablecimiento de contraseña
CREATE TABLE password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token VARCHAR(128) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Índices para rendimiento
CREATE INDEX idx_sales_created_at ON sales(created_at);
CREATE INDEX idx_purchases_created_at ON purchases(created_at);
CREATE INDEX idx_products_code ON products(code);
CREATE INDEX idx_products_barcode ON products(barcode);
CREATE INDEX idx_clients_document ON clients(document);
```

---

## 🎨 **Especificaciones de Interfaz**

### Diseño General
- **Layout principal**: Sidebar izquierdo fijo (250px) + área de contenido
- **Responsive**: Sidebar colapsable en pantallas pequeñas
- **Tema dinámico**: Extrae color dominante del logo automáticamente
- **Tipografía**: Inter, system-ui (fuentes del sistema)

### Sistema de Colores Dinámico
```javascript
// Algoritmo de extracción de color del logo
function extractDominantColor(imagePath) {
  // 1. Cargar imagen y redimensionar a 32x32
  // 2. Obtener datos de píxeles RGB
  // 3. Filtrar píxeles con baja saturación (<25%)
  // 4. Filtrar valores extremos (muy claros/oscuros)
  // 5. Agrupar en bins de 8x8x8 (RGB)
  // 6. Encontrar bin con mayor frecuencia
  // 7. Calcular promedio RGB
  // 8. Calcular color de texto (YIQ luminosity)
  // 9. Retornar paleta completa
  
  return {
    primary: '#1f2937',      // Color principal
    onPrimary: '#ffffff',    // Texto sobre color primario
    primarySoft: 'rgba(31,41,55,0.10)'  // Color suave (10% opacidad)
  };
}
```

### Componentes Clave

**Sidebar:**
- Logo de empresa (extrae color automáticamente)
- Menú vertical con iconos
- Indicador de página activa
- Usuario actual en la parte inferior

**Tablas:**
- Header sticky
- Paginación
- Búsqueda en tiempo real
- Ordenamiento por columnas
- Acciones inline (editar, ver, eliminar)

**Modales:**
- Centrado con overlay oscuro
- Animaciones de entrada/salida
- Botones de acción en footer
- Validación en tiempo real

**Formularios:**
- Validación client-side
- Autocompletado inteligente
- Cálculos automáticos (precios, totales)
- Estados de loading

---

## 📱 **Módulos Requeridos**

### 1. **Login/Autenticación**
- Formulario de login con validación
- Manejo de sesiones seguro
- Recuperación de contraseña
- Recordar sesión (opcional)

### 2. **Dashboard**
- 4 cards con estadísticas del día
- Gráfico de ventas (últimos 7 días)
- Lista de productos con stock bajo
- Últimas 5 ventas

### 3. **POS (Punto de Venta)**
**Layout optimizado:**
- Campo de búsqueda de productos (autocompletado)
- Campo de cliente (autocompletado)
- Tabla de carrito con productos
- Cálculo de totales en tiempo real
- Modal de pago con métodos: Efectivo, Tarjeta, Transferencia
- Generación automática de ticket PDF

**Funcionalidades especiales:**
- Búsqueda por código, nombre, barcode
- Carrito persistente en localStorage
- Cálculo automático de cambio
- Impresión directa de ticket
- Facturación para clientes registrados

### 4. **Productos**
- CRUD completo con formulario modal
- Lista con filtros (categoría, estado, stock bajo)
- Carga de imágenes
- Cálculo automático de precio de venta
- Gestión de stock
- Códigos de barras

### 5. **Clientes**
- CRUD completo
- Búsqueda inteligente
- Historial de compras
- Exportación de datos

### 6. **Categorías**
- CRUD simple en modal
- Contador de productos por categoría

### 7. **Proveedores**
- CRUD completo
- Productos asociados
- Historial de compras

### 8. **Compras**
- Formulario de compra con tabla dinámica
- Selección de proveedor
- Agregado de productos con cantidades y costos
- Actualización automática de stock
- Recibo imprimible

### 9. **Gastos/Egresos**
- Formulario simple con categorías
- Restricción: vendedores máximo 1 gasto/día
- Filtros por fecha, categoría, usuario
- Solo editable el mismo día

### 10. **Cierre de Caja**
- Cálculo automático de ventas por método de pago
- Ingreso de efectivo real
- Detección de faltantes/sobrantes
- PDF del arqueo
- Un cierre por usuario por día

### 11. **Facturas**
- Lista de facturas con filtros
- Generación desde ventas
- PDF profesional con logo
- Solo para clientes registrados
- Numeración automática

### 12. **Reportes**
- Ventas por período
- Productos más vendidos
- Inventario valorizado
- Compras por período
- Gastos por categoría
- Ganancias (bruta y neta)
- Gráficos interactivos
- Exportación a PDF

### 13. **Configuración**
- Datos de empresa
- Logo (con extracción de color)
- Moneda y posición
- Porcentaje de impuesto
- Margen de ganancia default
- Gestión de usuarios

---

## 🔐 **Sistema de Permisos**

### Roles y Accesos

**Administrador:**
- ✅ Acceso total a todos los módulos
- ✅ Gestión de usuarios
- ✅ Configuración del sistema
- ✅ Todos los reportes

**Vendedor:**
- ✅ POS completo
- ✅ Productos (solo lectura)
- ✅ Clientes (CRUD sin eliminar)
- ✅ Gastos (1 por día máximo)
- ✅ Cierre de caja (solo propios)
- ✅ Facturas (solo propias)
- ❌ Sin acceso a reportes, compras, configuración

**Implementación:**
```javascript
// Matriz de permisos
const PERMISSIONS = {
  seller: {
    'pos': ['view', 'create'],
    'products': ['view'],
    'clients': ['view', 'create', 'edit'],
    'expenses': ['view', 'create'],  // limitado a 1/día
    'cash-closure': ['view', 'create'],  // solo propios
    'invoices': ['view']  // solo propias
  },
  admin: {
    '*': ['*']  // acceso total
  }
};

function hasPermission(module, action, userRole) {
  if (userRole === 'admin') return true;
  const rolePerms = PERMISSIONS[userRole];
  return rolePerms[module]?.includes(action) || rolePerms[module]?.includes('*');
}
```

---

## 🔄 **Flujos de Trabajo Principales**

### Flujo POS (Venta)
```
1. Login → 2. Abrir POS → 3. Buscar productos → 4. Agregar al carrito
→ 5. (Opcional) Seleccionar cliente → 6. "Cobrar" → 7. Modal de pago
→ 8. Seleccionar método → 9. Ingresar monto → 10. Calcular cambio
→ 11. "Confirmar" → 12. Crear venta → 13. Reducir stock → 14. Generar ticket
→ 15. Imprimir → 16. Limpiar carrito
```

### Flujo Compra
```
1. Login (admin) → 2. "Compras" → 3. "Nueva Compra" → 4. Seleccionar proveedor
→ 5. Agregar productos → 6. Ingresar cantidades/costos → 7. "Guardar"
→ 8. Crear compra → 9. Incrementar stock → 10. Actualizar costos → 11. Generar recibo
```

### Flujo Cierre de Caja
```
1. Login → 2. "Cierre de Caja" → 3. "Nuevo Cierre" → 4. Ingresar efectivo inicial
→ 5. Calcular ventas automáticamente → 6. Contar efectivo real → 7. Calcular diferencia
→ 8. Agregar notas → 9. "Guardar" → 10. Generar PDF → 11. Imprimir
```

---

## 📊 **Cálculos Importantes**

### Precios con Impuesto
```javascript
// Los precios YA incluyen impuesto
// Para desglosar:
function calculateTax(totalWithTax, taxPercent) {
  const taxRate = taxPercent / 100;
  const baseAmount = totalWithTax / (1 + taxRate);
  const taxAmount = totalWithTax - baseAmount;
  return { baseAmount, taxAmount };
}

// Para calcular precio de venta:
function calculateSalePrice(cost, marginPercent, taxPercent) {
  const priceWithoutTax = cost * (1 + marginPercent / 100);
  const priceWithTax = priceWithoutTax * (1 + taxPercent / 100);
  return priceWithTax;
}
```

### Ganancias
```javascript
function calculateProfit(saleItems) {
  let totalProfit = 0;
  saleItems.forEach(item => {
    const itemProfit = (item.unit_price - item.unit_cost) * item.quantity;
    totalProfit += itemProfit;
  });
  return totalProfit;
}
```

### Cierre de Caja
```javascript
function calculateCashClosure(initialCash, cashSales, cashExpenses, actualCash) {
  const expectedCash = initialCash + cashSales - cashExpenses;
  const difference = actualCash - expectedCash;
  return { expectedCash, difference };
}
```

---

## 📄 **PDFs Requeridos**

### 1. Ticket de Venta (80mm)
- Logo pequeño
- Datos de empresa
- Fecha/hora
- Productos vendidos
- Total y método de pago
- Cambio (si efectivo)

### 2. Factura Formal (Carta)
- Encabezado profesional con logo
- Datos de empresa y cliente
- Número de factura
- Tabla de productos
- Subtotal, impuesto, total
- Firma/sello

### 3. Recibo de Compra
- Datos del proveedor
- Productos comprados
- Cantidades y costos
- Total de compra

### 4. Cierre de Caja
- Encabezado con logo
- Desglose de ventas por método
- Lista de gastos
- Cálculo esperado vs real
- Diferencia resaltada

---

## 🚀 **Archivos de Configuración**

### package.json
```json
{
  "name": "inventory-system",
  "version": "1.0.0",
  "main": "main.js",
  "scripts": {
    "start": "electron .",
    "dev": "electron . --dev",
    "build": "electron-builder"
  },
  "dependencies": {
    "better-sqlite3": "^9.2.2",
    "bcrypt": "^5.1.1",
    "date-fns": "^3.0.0",
    "uuid": "^9.0.1",
    "jspdf": "^2.5.1",
    "html2canvas": "^1.4.1",
    "chart.js": "^4.4.0"
  },
  "devDependencies": {
    "electron": "^27.1.0",
    "electron-builder": "^24.6.4"
  }
}
```

### main.js (Proceso Principal)
```javascript
const { app, BrowserWindow, ipcMain } = require('electron');
const path = require('path');
const Database = require('better-sqlite3');

let mainWindow;
let db;

function createMainWindow() {
  mainWindow = new BrowserWindow({
    width: 1400,
    height: 900,
    webPreferences: {
      nodeIntegration: false,
      contextIsolation: true,
      preload: path.join(__dirname, 'preload.js')
    }
  });
  
  mainWindow.loadFile('src/frontend/login.html');
}

function initDatabase() {
  db = new Database('data/inventory.sqlite');
  // Ejecutar schema.sql si es primera vez
}

app.whenReady(() => {
  initDatabase();
  createMainWindow();
});
```

---

## ⭐ **Características Especiales**

1. **Tema Automático**: Extrae color del logo y aplica a toda la interfaz
2. **Búsqueda Inteligente**: Autocompletado en tiempo real en POS
3. **Carrito Persistente**: Se mantiene entre sesiones
4. **Cálculos Automáticos**: Precios, impuestos, cambios
5. **PDFs Profesionales**: Con logo y formato empresarial
6. **Validaciones Robustas**: Client-side y server-side
7. **Auditoría Completa**: Log de todas las acciones
8. **Responsive**: Funciona en cualquier resolución
9. **Offline**: No requiere internet (base de datos local)
10. **Multiplataforma**: Windows, Mac, Linux

---

## 🎯 **Entregables Esperados**

1. **Aplicación completa funcional** con todos los módulos
2. **Base de datos SQLite** con datos de ejemplo
3. **Documentación** de instalación y uso
4. **Archivo ejecutable** para distribución
5. **Código fuente** bien estructurado y comentado

---

## 💡 **Notas Importantes**

- **Prioridad en POS**: El módulo más crítico es el POS, debe ser ultra rápido
- **Seguridad**: Usar bcrypt para passwords, validar todos los inputs
- **Rendimiento**: Optimizar consultas SQLite, usar índices
- **UX**: Interfaz intuitiva, atajos de teclado, feedback visual
- **Errores**: Manejo graceful de errores con mensajes claros

**¡Desarrolla una aplicación profesional, rápida y fácil de usar!** 🚀