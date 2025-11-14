# Módulo de Egresos / Gastos

## Descripción
Sistema para registrar y gestionar egresos operativos del negocio (alquiler, servicios, salarios, etc.). Permite calcular la **Utilidad Neta** restando los egresos de las ganancias brutas.

## Características

### 1. Registro Simple
- **Descripción libre**: Sin necesidad de categorías, solo escribir el concepto del gasto
- **Monto**: Valor del egreso
- **Fecha**: Cuándo se realizó el gasto
- **Método de pago**: Efectivo, Tarjeta, Transferencia, Cheque
- **Número de recibo** (opcional): Para control fiscal
- **Notas adicionales** (opcional): Detalles extra

### 2. Listado y Filtros
- Búsqueda por descripción
- Filtro por rango de fechas (desde - hasta)
- Filtro por método de pago
- Paginación (10, 20, 50, 100 resultados)
- Total general y totales filtrados

### 3. Reportes
Nueva tarjeta en **Reportes** que muestra:

**Utilidad Neta = Ganancias - Egresos**

Con filtros por:
- Día específico
- Mes actual
- Mes específico  
- Año completo

## Archivos Creados

### Base de Datos
- `db/migrations/20251028_add_expenses.sql` - Tabla expenses

### Frontend
- `public/expenses.php` - Listado de egresos con filtros
- `public/expense_form.php` - Formulario crear/editar egreso

### Backend API
- `public/api/expenses.php` - CRUD completo (GET, POST, PUT, DELETE)
- `public/api/reports.php` - Nuevo endpoint `expenses_summary`

### Navegación
- Enlace agregado en sidebar: **Dashboard → POS → Categorías → Proveedores → Productos → Compras → **Egresos** → Clientes → Facturas → Reportes**

## Tabla de BD

```sql
CREATE TABLE expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  date DATE NOT NULL,
  payment_method VARCHAR(50) DEFAULT 'Efectivo',
  receipt_number VARCHAR(100),
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## Permisos
- Solo **administradores** pueden acceder al módulo de egresos
- Los vendedores NO tienen acceso

## Uso

1. **Registrar un egreso**:
   - Ir a "Egresos" en el menú
   - Click en "Nuevo Egreso"
   - Completar descripción y monto (obligatorios)
   - Seleccionar fecha y método de pago
   - Guardar

2. **Ver utilidad neta**:
   - Ir a "Reportes"
   - Ver tarjeta "Utilidad Neta"
   - Seleccionar período (día, mes, año)
   - Compara automáticamente: Ganancias - Egresos

3. **Editar/Eliminar**:
   - En la lista de egresos, usar iconos de editar (lápiz) o eliminar (basura)
   - Confirmación antes de eliminar

## Ventajas

✅ **Simple y rápido**: No necesitas categorizar, solo describir
✅ **Visión completa**: Conoce la utilidad real del negocio
✅ **Control financiero**: Todos los gastos registrados en un solo lugar
✅ **Flexible**: Cualquier tipo de gasto se puede registrar
✅ **Auditoría**: Historial completo con usuario y fecha

## Próximas Mejoras (Opcionales)

- Exportar egresos a CSV/Excel
- Gráfico de egresos por mes
- Comparativa de egresos mes a mes
- Alertas de gastos altos
- Presupuestos mensuales
