# 📊 Módulo de Cierre de Caja

## Descripción

El módulo de **Cierre de Caja** permite realizar un arqueo diario del efectivo, comparando el monto esperado (según ventas en efectivo) con el monto real contado en caja. Genera reportes detallados con todas las transacciones del día y calcula automáticamente sobrantes o faltantes.

## Características Principales

### 1. ✅ Cálculo Automático de Totales del Día
- **Total de ventas**: Todas las transacciones del día
- **Desglose por método de pago**:
  - Ventas en Efectivo
  - Ventas con Tarjeta
  - Transferencias/Cheques
- **Total de egresos**: Gastos operativos del día
- **Efectivo esperado**: Suma de ventas en efectivo (lo que debería estar en caja)

### 2. 💰 Registro del Monto Real
- Campo para ingresar el efectivo realmente contado en caja
- Cálculo automático de diferencia:
  - **Sobrante** (positivo): Hay más dinero del esperado
  - **Faltante** (negativo): Falta dinero
  - **Cuadrado** (cero): El monto coincide exactamente
- Indicadores visuales con colores (verde/rojo/azul)

### 3. 📝 Notas y Observaciones
- Campo de texto para documentar:
  - Razones de diferencias
  - Eventos especiales del día
  - Incidencias o irregularidades

### 4. 🗂️ Historial Completo
- Lista de todos los cierres realizados
- Información resumida por cierre:
  - Fecha del cierre
  - Usuario que lo realizó
  - Totales de ventas y egresos
  - Diferencia encontrada
- Paginación y ordenamiento por fecha descendente

### 5. 🖨️ Reporte Imprimible/PDF
- Generación de reporte profesional con:
  - **Encabezado**: Fecha, usuario, hora de generación
  - **Resumen del día**: Totales por método de pago
  - **Comparación**: Esperado vs Real
  - **Diferencia destacada**: Con código de colores
  - **Detalle de ventas**: Tabla con todas las transacciones
  - **Detalle de egresos**: Tabla con todos los gastos
  - **Notas**: Observaciones del cierre
  - **Firma**: Espacio para firma del responsable
- Opción de imprimir o guardar como PDF desde el navegador

### 6. 🔒 Seguridad
- **Solo administradores** pueden realizar cierres
- **Un cierre por fecha**: No permite duplicados
- **Trazabilidad**: Registra quién y cuándo realizó cada cierre
- **Tokens CSRF**: Protección contra ataques
- **Logs de auditoría**: Registro en activity_logs

## Archivos del Sistema

### Base de Datos
```
db/migrations/20251028_add_cash_closures.sql
```
- Tabla `cash_closures` con todos los campos necesarios
- Índices en `closure_date` y `user_id` para consultas rápidas
- Relación FK con tabla `users`

### Backend (API)
```
public/api/cash_closure.php
```
Endpoints:
- **GET** `?action=summary&date=YYYY-MM-DD`: Obtiene resumen del día
- **GET** `?action=history&page=1&per_page=20`: Lista historial de cierres
- **GET** `?action=details&id=X`: Obtiene detalles de un cierre específico
- **POST**: Crea nuevo cierre de caja
- **DELETE**: Elimina un cierre (solo admin)

### Frontend
```
public/cash_closure.php
```
Interfaz principal con:
- Selector de fecha
- Formulario de cierre
- Resumen visual del día
- Input de monto real
- Indicador de diferencia
- Historial con paginación

```
public/cash_closure_print.php
```
Página de impresión/exportación:
- Diseño optimizado para impresión
- Estilos @media print
- Botón de impresión (genera PDF en navegador)
- Detalle completo de transacciones

### Navegación
```
public/_sidebar.php
```
- Nuevo enlace "Cierre de Caja" (posición 10.5)
- Icono: `bi-cash-stack`
- Solo visible para administradores

## Estructura de la Base de Datos

```sql
CREATE TABLE cash_closures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    closure_date DATE NOT NULL,
    
    -- Totales calculados
    sales_count INT DEFAULT 0,
    total_sales DECIMAL(12,2) DEFAULT 0.00,
    total_expenses DECIMAL(12,2) DEFAULT 0.00,
    expected_cash DECIMAL(12,2) DEFAULT 0.00,
    
    -- Monto real y diferencia
    actual_cash DECIMAL(12,2) DEFAULT 0.00,
    difference DECIMAL(12,2) DEFAULT 0.00,
    
    -- Desglose por método
    cash_sales DECIMAL(12,2) DEFAULT 0.00,
    card_sales DECIMAL(12,2) DEFAULT 0.00,
    transfer_sales DECIMAL(12,2) DEFAULT 0.00,
    
    -- Metadata
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_closure_date (closure_date),
    INDEX idx_user_id (user_id)
);
```

## Flujo de Uso

### Realizar Cierre de Caja

1. **Acceder al módulo**
   - Navegar a "Cierre de Caja" en el menú lateral
   - Solo administradores tienen acceso

2. **Seleccionar fecha**
   - Por defecto muestra la fecha actual
   - Se puede seleccionar cualquier fecha

3. **Cargar resumen del día**
   - Click en "Cargar Resumen del Día"
   - El sistema calcula automáticamente:
     - Total de ventas
     - Ventas por método de pago
     - Total de egresos
     - Efectivo esperado en caja

4. **Contar efectivo**
   - Hacer arqueo físico de la caja
   - Ingresar el monto real contado

5. **Verificar diferencia**
   - El sistema muestra automáticamente:
     - Sobrante (verde): Hay más dinero
     - Faltante (rojo): Falta dinero
     - Cuadrado (azul): Coincide exactamente

6. **Agregar notas** (opcional)
   - Documentar razones de diferencias
   - Notas sobre eventos especiales
   - Cualquier observación relevante

7. **Guardar cierre**
   - Click en "Guardar Cierre de Caja"
   - Confirmar la operación
   - El cierre queda registrado permanentemente

### Consultar Historial

1. **Ver lista de cierres**
   - En la misma página, sección "Historial"
   - Muestra todos los cierres ordenados por fecha

2. **Imprimir reporte**
   - Click en el icono de impresora
   - Se abre ventana con reporte detallado
   - Opciones:
     - Imprimir directamente
     - Guardar como PDF (Ctrl+P → Guardar como PDF)
     - Cerrar ventana

3. **Eliminar cierre** (si es necesario)
   - Click en icono de basura
   - Confirmar eliminación
   - Solo en casos excepcionales

## Cálculos Realizados

### Efectivo Esperado
```
expected_cash = Σ(ventas donde payment_method = 'Efectivo')
```

### Diferencia
```
difference = actual_cash - expected_cash

Si difference > 0 → SOBRANTE (hay más dinero)
Si difference < 0 → FALTANTE (falta dinero)
Si difference = 0 → CUADRADO (coincide)
```

### Total de Ventas
```
total_sales = Σ(ventas del día)
```

### Desglose por Método
```
cash_sales = Σ(ventas donde payment_method = 'Efectivo')
card_sales = Σ(ventas donde payment_method = 'Tarjeta')
transfer_sales = Σ(ventas donde payment_method IN ('Transferencia', 'Cheque'))
```

## Permisos

- **Acceso al módulo**: Solo administradores (`is_admin()`)
- **Crear cierre**: Administradores
- **Ver historial**: Administradores
- **Eliminar cierre**: Administradores
- **Imprimir reporte**: Administradores

## Validaciones

### Backend
- ✅ Fecha es obligatoria
- ✅ Monto real debe ser número válido ≥ 0
- ✅ No permite cierres duplicados para la misma fecha
- ✅ Token CSRF válido
- ✅ Usuario autenticado y con rol admin

### Frontend
- ✅ Fecha seleccionada antes de cargar resumen
- ✅ Monto real válido antes de guardar
- ✅ Confirmación antes de guardar
- ✅ Confirmación antes de eliminar

## Ventajas del Sistema

### 1. Control Financiero
- Detecta diferencias diarias inmediatamente
- Identifica patrones de faltantes/sobrantes
- Mejora la trazabilidad del efectivo

### 2. Trazabilidad
- Registro de quién hizo cada cierre
- Fecha y hora exactas
- Notas documentadas

### 3. Auditoría
- Historial completo consultable
- Reportes imprimibles para archivos físicos
- Detalle de todas las transacciones

### 4. Prevención de Pérdidas
- Arqueo diario obligatorio
- Identificación temprana de irregularidades
- Responsabilidad clara por turno/día

### 5. Reportes Profesionales
- Formato listo para imprimir
- Información completa y clara
- Exportable a PDF

## Mejoras Futuras Sugeridas

1. **Cierres por Turno**
   - Múltiples cierres en un día (mañana/tarde/noche)
   - Asignación de turno a cada usuario

2. **Denominaciones**
   - Contar billetes y monedas por denominación
   - Cuadre automático del total

3. **Gráficos Históricos**
   - Tendencia de diferencias en el tiempo
   - Identificar días problemáticos
   - Alertas de patrones anormales

4. **Exportación Excel**
   - Además del PDF, generar archivo .xlsx
   - Incluir todos los detalles en hojas separadas

5. **Notificaciones**
   - Alertar si hay diferencia mayor a X%
   - Recordatorio automático si no se hizo cierre

6. **Conciliación Bancaria**
   - Relacionar ventas con tarjeta con depósitos
   - Conciliar transferencias con estado de cuenta

7. **Cierre de Caja desde POS**
   - Botón directo en el punto de venta
   - Flujo simplificado al final del día

## Casos de Uso

### Caso 1: Día Normal - Cuadrado
```
Ventas en efectivo: $1,500.00
Efectivo contado: $1,500.00
Diferencia: $0.00 (CUADRADO ✅)
Notas: "Día normal sin incidencias"
```

### Caso 2: Sobrante por Error de Cambio
```
Ventas en efectivo: $2,300.00
Efectivo contado: $2,325.00
Diferencia: +$25.00 (SOBRANTE 📈)
Notas: "Cliente no recogió cambio de $25 en venta #143"
```

### Caso 3: Faltante por Cambio Incorrecto
```
Ventas en efectivo: $1,800.00
Efectivo contado: $1,750.00
Diferencia: -$50.00 (FALTANTE 📉)
Notas: "Error al dar cambio en venta #156, entregado $100 en lugar de $50"
```

## Soporte y Mantenimiento

### Problemas Comunes

**P: No puedo crear cierre para hoy**
R: Verifica que no exista ya un cierre para esa fecha.

**P: Los totales no coinciden**
R: Asegúrate de que todas las ventas del día estén registradas correctamente.

**P: No veo el módulo en el menú**
R: Solo los administradores tienen acceso a Cierre de Caja.

**P: Error al guardar cierre**
R: Verifica que el monto real sea un número válido mayor o igual a cero.

### Mantenimiento

- **Respaldos**: La tabla `cash_closures` debe incluirse en backups diarios
- **Logs**: Revisar `activity_logs` para auditoría
- **Limpieza**: No se recomienda eliminar cierres históricos (son para auditoría)

## Conclusión

El módulo de Cierre de Caja es una herramienta esencial para el control financiero diario. Permite detectar diferencias inmediatamente, mantener trazabilidad completa y generar reportes profesionales para auditoría.

**Beneficios clave:**
- ✅ Control diario del efectivo
- ✅ Detección temprana de irregularidades
- ✅ Trazabilidad completa
- ✅ Reportes listos para auditoría
- ✅ Responsabilidad clara por día

---

**Fecha de implementación:** 28 de octubre de 2025  
**Versión:** 1.0  
**Estado:** ✅ Producción
