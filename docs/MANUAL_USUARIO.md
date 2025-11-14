# Manual de Usuario - Sistema de Inventario y Ventas

**Versión 1.0 | Octubre 2025**

Este manual te guiará paso a paso en el uso del sistema de inventario y punto de venta. Aprenderás a gestionar productos, realizar ventas, emitir facturas, generar reportes y configurar el sistema.

---

## Índice

1. [Inicio de sesión](#1-inicio-de-sesión)
2. [Panel de control (Dashboard)](#2-panel-de-control-dashboard)
3. [Gestión de productos](#3-gestión-de-productos)
4. [Categorías](#4-categorías)
5. [Proveedores](#5-proveedores)
6. [Clientes](#6-clientes)
7. [Compras (Entradas de inventario)](#7-compras-entradas-de-inventario)
8. [Punto de venta (POS)](#8-punto-de-venta-pos)
9. [Facturación](#9-facturación)
10. [Gastos/Egresos](#10-gastos-egresos)
11. [Cierre de Caja](#11-cierre-de-caja)
12. [Reportes y análisis](#12-reportes-y-análisis)
13. [Configuración del sistema](#13-configuración-del-sistema)
14. [Gestión de usuarios](#14-gestión-de-usuarios)
15. [Recuperación de contraseña](#15-recuperación-de-contraseña)
16. [Permisos por rol](#16-permisos-por-rol)
17. [Preguntas frecuentes](#17-preguntas-frecuentes)

---

## 1. Inicio de sesión

### Acceder al sistema

1. Abre tu navegador web (Chrome, Firefox, Edge).
2. Ingresa la dirección:(la URL que te hayan proporcionado).
3. Verás la pantalla de inicio de sesión.

### Credenciales

- **Usuario**: El nombre de usuario que te fue asignado (ejemplo: `admin`, `vendedor1`).
- **Contraseña**: Tu contraseña personal.

### Primer acceso

Si es la primera vez que accedes:
- Usuario predeterminado: `admin`
- Contraseña: la que configuró el administrador del sistema.
- **Importante**: Cambia tu contraseña después del primer inicio de sesión.

---

## 2. Panel de control (Dashboard)

El Dashboard es la primera pantalla que ves al iniciar sesión. Muestra un resumen de la actividad del negocio.

### Tarjetas de resumen

**Ventas hoy**
- Muestra el número total de ventas realizadas hoy.
- Monto total de ventas del día.

**Stock bajo**
- Cantidad de productos que están por debajo del nivel mínimo.
- **Lista de 5 productos** con stock más bajo.
- Muestra código, nombre, stock actual y stock mínimo.
- Indicador visual por color:
  - 🔴 Rojo: Stock < 50% del mínimo (crítico)
  - 🟡 Amarillo: Stock entre 50-100% del mínimo (advertencia)

**Productos**
- Total de productos activos en el inventario.


### Últimas ventas

Tabla con las 10 ventas más recientes:
- Fecha y hora de la venta
- Cliente
- Total
- Usuario que realizó la venta

### Productos con stock bajo

Lista de productos que necesitan reposición urgente:
- Código del producto
- Nombre
- Stock actual
- Stock mínimo requerido

---

## 3. Gestión de productos

### Ver lista de productos

1. En el menú lateral, haz clic en **"Productos"**.
2. Verás una tabla con todos los productos:
   - Código
   - Nombre
   - Categoría
   - Proveedor
   - Precio
   - Costo
   - Stock actual
   - Stock mínimo

### Buscar un producto

- Usa la barra de búsqueda en la parte superior.
- Puedes buscar por código, nombre, categoría o proveedor.
- Los resultados se actualizan mientras escribes.

### Agregar un nuevo producto

1. Haz clic en el botón **"Agregar Nuevo"** (arriba a la derecha).
2. Completa el formulario:
   - **Código**: Código único del producto (ejemplo: `PROD001`).
   - **Nombre**: Nombre descriptivo del producto.
   - **Categoría**: Selecciona una categoría existente.
   - **Proveedor**: Selecciona el proveedor.
   - **Precio**: Precio de venta al público.
   - **Costo**: Costo de adquisición (opcional).
   - **Stock**: Cantidad inicial en inventario.
   - **Stock mínimo**: Nivel de alerta (cuando llegue a este número, aparecerá en "stock bajo").
   - **Descripción**: Información adicional (opcional).
3. Haz clic en **"Guardar"**.

### Editar un producto

1. En la lista de productos, haz clic en el ícono de **lápiz** (editar) junto al producto.
2. Modifica los campos necesarios.
3. Haz clic en **"Guardar"**.

**Nota**: No puedes cambiar el código de un producto una vez creado.

### Eliminar un producto

1. Haz clic en el ícono de **papelera** (eliminar).
2. Confirma la eliminación.

**Advertencia**: No podrás eliminar productos que tengan ventas o compras asociadas. En su lugar, puedes marcarlo como inactivo.

---

## 4. Categorías

Las categorías te ayudan a organizar tus productos por tipo (ejemplo: Electrónica, Alimentos, Ropa).

### Ver categorías

1. En el menú lateral, haz clic en **"Categorías"** (solo disponible para administradores).
2. Verás la lista de todas las categorías existentes.

### Agregar una categoría

1. Haz clic en **"Agregar Nuevo"**.
2. Completa:
   - **Nombre**: Nombre de la categoría (ejemplo: "Bebidas").
   - **Descripción**: Descripción opcional.
3. Haz clic en **"Guardar"**.

### Editar o eliminar categoría

- Usa los íconos de **lápiz** (editar) o **papelera** (eliminar) junto a cada categoría.
- No puedes eliminar categorías que tengan productos asignados.

---

## 5. Proveedores

Los proveedores son las empresas o personas que te suministran los productos.

### Ver proveedores

1. En el menú lateral, haz clic en **"Proveedores"** (solo administradores).
2. Verás la lista completa de proveedores.

### Agregar un proveedor

1. Haz clic en **"Agregar Nuevo"**.
2. Completa:
   - **Nombre**: Nombre de la empresa o persona.
   - **Contacto**: Nombre de la persona de contacto.
   - **Teléfono**: Número de teléfono.
   - **Email**: Correo electrónico.
   - **Dirección**: Dirección física (opcional).
3. Haz clic en **"Guardar"**.

### Editar o eliminar proveedor

- Usa los íconos correspondientes en la lista.
- No puedes eliminar proveedores con productos o compras asociadas.

---

## 6. Clientes

Registra a tus clientes para llevar un control de ventas y emitir facturas.

**Nota importante**: Los vendedores también tienen acceso al módulo de clientes con permisos limitados (ver, crear, editar). No pueden eliminar clientes.

### Ver clientes

1. En el menú lateral, haz clic en **"Clientes"**.
2. Verás la lista de clientes registrados.

### Agregar un cliente

1. Haz clic en **"Agregar Nuevo"** (administradores y vendedores).
2. Completa:
   - **Nombre**: Nombre completo o razón social.
   - **Documento**: RUC, DNI o número de identificación.
   - **Teléfono**: Número de contacto.
   - **Email**: Correo electrónico.
   - **Dirección**: Dirección física (opcional).
3. Haz clic en **"Guardar"**.

### Editar cliente

- Administradores y vendedores pueden editar clientes.
- Usa el ícono de **lápiz** para modificar los datos.

### Eliminar cliente

- **Solo administradores** pueden eliminar clientes.
- Los clientes con facturas asociadas no pueden eliminarse.

---

## 7. Compras (Entradas de inventario)

Registra las compras a proveedores para aumentar el stock de tus productos.

### Ver historial de compras

1. En el menú lateral, haz clic en **"Compras"**.
2. Verás todas las compras registradas con:
   - Número de factura
   - Proveedor
   - Total
   - Fecha
   - Usuario que registró la compra

### Registrar una nueva compra

1. Haz clic en **"Agregar Nuevo"**.
2. Completa:
   - **Proveedor**: Selecciona el proveedor.
   - **Número de factura**: Número de la factura del proveedor (opcional).
   - **Notas**: Observaciones adicionales (opcional).
3. **Agrega productos**:
   - Escribe el código o nombre del producto.
   - Selecciona el producto de la lista.
   - Ingresa la **cantidad** recibida.
   - Ingresa el **costo unitario** (precio que pagaste por unidad).
   - El subtotal se calcula automáticamente.
   - Haz clic en **"Agregar"**.
4. Repite para todos los productos de la compra.
5. Revisa el **total general**.
6. Haz clic en **"Guardar Compra"**.

**Efecto**: El stock de cada producto se incrementará automáticamente con las cantidades ingresadas.

### Ver comprobante de compra

- Haz clic en el ícono de **impresora** junto a cualquier compra para ver e imprimir el comprobante.

---

## 8. Punto de venta (POS)

El módulo de Punto de Venta te permite realizar ventas rápidas con un carrito de compras.

### Acceder al POS

1. En el menú lateral, haz clic en **"Punto de Venta"** o **"POS"**.
2. Verás la interfaz de venta dividida en dos columnas:
   - **Izquierda**: Búsqueda de productos y detalles.
   - **Derecha**: Carrito de compra.

### Agregar productos al carrito

**Opción 1: Búsqueda por código (recomendado para códigos de barras)**
1. En el campo "Buscar producto por código", escribe el código del producto.
2. Presiona **Enter**.
3. El producto se agregará automáticamente al carrito con cantidad 1.

**Opción 2: Búsqueda por nombre**
1. En el campo de búsqueda de productos, escribe el nombre.
2. Aparecerán sugerencias mientras escribes.
3. Haz clic en el producto deseado para agregarlo.

### Modificar el carrito

- **Cambiar cantidad**: Modifica el número en el campo "Cantidad" de cada producto.
- **Eliminar producto**: Haz clic en el ícono de **papelera** roja junto al producto.

### Seleccionar cliente (opcional)

1. En el campo "Cliente", escribe el nombre o documento.
2. Selecciona el cliente de las sugerencias.
3. Si no existe, déjalo en blanco (se registrará como "Cliente genérico").

**Nota**: Para emitir factura, debes seleccionar un cliente registrado.

### Método de pago

- Selecciona el método: **Efectivo**, **Tarjeta**, **Transferencia**, etc.

### Finalizar la venta

1. Revisa el **subtotal**, **impuesto** (si aplica) y **total**.
2. Haz clic en el botón **"Cobrar"** (botón grande azul).
3. Se registrará la venta y se abrirá automáticamente el **ticket** para imprimir.

**Efecto**: El stock de cada producto vendido se reducirá automáticamente.

### Crear factura

**IMPORTANTE**: El sistema ahora permite generar facturas desde ventas existentes sin duplicar el registro.

**Opción 1: Facturar durante la venta**
1. **Antes de cobrar**, asegúrate de seleccionar un cliente registrado.
2. Agrega los productos al carrito.
3. Haz clic en **"Facturar"** (en lugar de "Cobrar").
4. Se registrará la venta Y se generará la factura automáticamente.
5. Se abrirá el documento para imprimir.

**Opción 2: Generar factura después de la venta**
1. Ve al módulo **"Facturas"** en el menú lateral.
2. Verás una sección **"Generar Factura desde Venta"**.
3. Busca la venta por:
   - Número de venta
   - Cliente (si la venta tiene cliente asociado)
   - Fecha de la venta
4. Haz clic en **"Ver Detalles"** de la venta deseada.
5. Selecciona el cliente (si la venta no tenía uno).
6. Haz clic en **"Generar Factura"**.
7. La factura se creará con un número único secuencial.

**Ventajas de este sistema**:
- ✅ No duplica la venta en la base de datos
- ✅ Mantiene la relación 1:1 entre venta y factura
- ✅ El stock solo se descuenta una vez (en la venta)
- ✅ Puedes facturar ventas antiguas que no tenían factura
- ✅ No puedes generar dos facturas para la misma venta

### Limpiar carrito

- Haz clic en **"Limpiar"** para vaciar el carrito, quitar el cliente seleccionado y reiniciar el método de pago.

### Persistencia del carrito

El sistema guarda automáticamente tu carrito en el navegador. Si cierras la página o cambias de módulo, tu carrito se mantendrá cuando regreses al POS.

---

## 9. Facturación

Gestiona y consulta las facturas emitidas.

### Ver lista de facturas

1. En el menú lateral, haz clic en **"Facturas"**.
2. Verás todas las facturas con:
   - Número de factura
   - Fecha
   - Cliente
   - Total
   - Usuario que emitió la factura

### Filtrar facturas

Puedes filtrar por:
- **Fecha**: Selecciona una fecha específica.
- **Cliente**: Escribe el nombre del cliente.
- **Vendedor**: Escribe el nombre del usuario que realizó la venta.

Haz clic en **"Filtrar"** para aplicar los filtros o **"Limpiar"** para ver todas.

### Paginación

- Usa los selectores **"Resultados por página"** para elegir cuántas facturas ver (10, 20, 50, 100).
- Navega con los botones **"Anterior"** y **"Siguiente"**.

### Ver e imprimir factura

- Haz clic en el ícono de **documento** junto a la factura.
- Se abrirá la vista de impresión con:
  - Logo de la empresa
  - Datos del cliente (nombre y teléfono)
  - Detalle de productos
  - Totales y firma del vendedor

---

## 10. Gastos/Egresos

Registra y controla todos los gastos operativos del negocio (servicios, compras menores, mantenimiento, etc.).

**Acceso**: Administradores y vendedores (ambos pueden crear y ver gastos).

### Ver lista de gastos

1. En el menú lateral, haz clic en **"Gastos"** o **"Egresos"**.
2. Verás todos los gastos registrados con:
   - Fecha
   - Descripción
   - Monto
   - Método de pago
   - Usuario que registró el gasto
   - Número de recibo (si aplica)

### Filtrar gastos

Puedes filtrar por:
- **Fecha**: Selecciona una fecha específica.
- **Usuario**: Filtra por quien registró el gasto.

Haz clic en **"Filtrar"** para aplicar o **"Limpiar"** para ver todos.

### Registrar un nuevo gasto

1. Haz clic en **"Agregar Nuevo"**.
2. Completa el formulario:
   - **Descripción**: Concepto del gasto (ejemplo: "Pago de luz", "Compra de útiles").
   - **Monto**: Cantidad gastada.
   - **Fecha**: Fecha en que se realizó el gasto (por defecto, hoy).
   - **Método de pago**: Efectivo, Tarjeta, Transferencia, etc.
   - **Número de recibo**: Opcional (número de factura o comprobante).
   - **Notas**: Información adicional (opcional).
3. Haz clic en **"Guardar"**.

### Editar un gasto

1. Haz clic en el ícono de **lápiz** junto al gasto.
2. Modifica los campos necesarios.
3. Guarda los cambios.

### Eliminar un gasto

1. Haz clic en el ícono de **papelera**.
2. Confirma la eliminación.

**Importante**: Los gastos se incluyen en el módulo de Cierre de Caja y en los reportes financieros.

---

## 11. Cierre de Caja

El cierre de caja permite realizar un arqueo diario del efectivo y reconciliar ingresos vs egresos.

**Acceso**: Solo administradores.

### Acceder al cierre de caja

1. En el menú lateral, haz clic en **"Cierre de Caja"**.
2. Verás el formulario de cierre y el historial de cierres anteriores.

### Realizar un cierre de caja

1. **Selecciona la fecha**: Por defecto muestra la fecha actual.
2. El sistema calcula automáticamente:
   - **Total de ventas**: Suma de todas las ventas del día.
   - **Total de gastos**: Suma de todos los egresos registrados.
   - **Efectivo esperado**: Ventas - Gastos.
3. **Ingresa el efectivo real**: Cuenta físicamente el dinero en caja.
4. El sistema calcula la **diferencia** (sobrante o faltante):
   - ✅ Verde: Diferencia de $0 (cuadra perfectamente).
   - 🟡 Amarillo: Diferencia entre -$10 y +$10 (tolerancia aceptable).
   - 🔴 Rojo: Diferencia mayor a $10 (requiere revisión).
5. **Notas**: Agrega observaciones sobre la diferencia o eventos del día.
6. Haz clic en **"Guardar Cierre"**.

### Ver e imprimir cierre

- Después de guardar, se abrirá automáticamente la vista de impresión.
- También puedes hacer clic en el ícono de **impresora** en cualquier cierre del historial.

El comprobante incluye:
- Fecha y hora del cierre
- Usuario que realizó el cierre
- Desglose de ventas y gastos
- Efectivo esperado vs real
- Diferencia y notas

### Exportar cierres

- Usa el botón **"Exportar PDF"** para descargar el cierre en PDF.
- Útil para respaldos contables.

### Historial de cierres

- Tabla con todos los cierres realizados.
- Puedes filtrar por fecha o usuario.
- Paginación para ver cierres históricos.

---

## 12. Reportes y análisis

El módulo de reportes te ayuda a analizar el desempeño de tu negocio.

**Acceso**: Solo administradores. Los vendedores NO tienen acceso a reportes.

### Acceder a reportes

1. En el menú lateral, haz clic en **"Reportes"**.

### Ventas del mes (solo administradores)

**Tarjeta de resumen**
- Muestra el total de ventas del período seleccionado.
- **Filtrar por**:
  - **Mes actual**: Total de ventas del mes en curso.
  - **Todo un año**: Selecciona un año para ver el total anual.
  - **Mes específico**: Selecciona año y mes para ver un mes en particular.

### Ventas últimos 30 días

- **Gráfica de línea** que muestra la evolución diaria de ventas.
- Usa el botón **"Exportar CSV"** para descargar los datos.

### Productos más vendidos

- **Gráfica de barras** con los 10 productos con más unidades vendidas.
- Exportable a CSV.

### Inventario bajo

- Tabla con productos cuyo stock está en o por debajo del nivel mínimo.
- Exportable a CSV.

### Historial de ventas (solo administradores)

**Filtros avanzados**
- **Fecha**: Selecciona una fecha específica.
- **Cliente**: Filtra por nombre de cliente.
- **Vendedor**: Filtra por usuario que realizó la venta.

**Acciones**
- Haz clic en el ícono de **ticket** para ver el comprobante de venta.
- Haz clic en el ícono de **factura** (si existe) para ver la factura asociada.

**Total filtrado**
- Cuando aplicas filtros, se muestra el **total de ventas** que cumplen los criterios y la cantidad de ventas.

**Paginación**
- Configura cuántos resultados ver por página (10, 20, 50, 100).
- Navega con **"Anterior"** y **"Siguiente"**.

---

## 13. Configuración del sistema

Solo los administradores pueden modificar la configuración del sistema.

### Acceder a configuración

1. En el menú lateral, haz clic en **"Configuración"**.

### Datos de la empresa

Completa la información de tu negocio:
- **Nombre de la empresa**: Aparecerá en tickets y facturas.
- **Dirección**: Dirección física del negocio.
- **Teléfono**: Número de contacto.
- **Email**: Correo electrónico.
- **RUC/NIT**: Número de identificación fiscal (opcional).

### Logo de la empresa

1. Haz clic en **"Seleccionar archivo"**.
2. Elige una imagen (PNG o JPG, máximo 2 MB).
3. El logo aparecerá en facturas y tickets.

**Importante**: El logo también se usará como **favicon** (ícono de la pestaña del navegador) en todas las páginas del sistema. Esto ayuda a identificar fácilmente el sistema entre tus pestañas abiertas.

**Recomendaciones para el logo**:
- Usa una imagen cuadrada para mejor visualización como favicon
- Tamaño recomendado: mínimo 64x64 píxeles
- Formatos compatibles: PNG (recomendado para transparencia) o JPG
- Si no subes un logo, se mostrará un ícono de tienda por defecto (🏪)

### Configuración de impuestos

- **Porcentaje de impuesto**: Ingresa el porcentaje de IVA/IGV que se aplicará en las ventas (ejemplo: 12 para 12%).

### Configuración de moneda

- **Símbolo de moneda**: Ingresa el símbolo (ejemplo: `$`, `S/`, `€`).
- **Posición del símbolo**: Selecciona si va a la izquierda (`$ 100.00`) o a la derecha (`100.00 $`).

### Guardar cambios

- Haz clic en **"Guardar Configuración"**.
- Los cambios se aplicarán de inmediato en todo el sistema.

---

## 14. Gestión de usuarios

Solo los administradores pueden crear y gestionar cuentas de usuario.

### Ver usuarios

1. En el menú lateral, haz clic en **"Usuarios"**.
2. Verás la lista con:
   - Nombre de usuario
   - Email
   - Nombre completo
   - Rol (Admin o Vendedor)
   - Estado (Activo/Inactivo)
   - Fecha de creación

### Agregar un usuario

1. Haz clic en **"Agregar Nuevo"**.
2. Completa:
   - **Nombre de usuario**: Único en el sistema (ejemplo: `vendedor1`).
   - **Email**: Correo electrónico único.
   - **Contraseña**: Contraseña temporal (el usuario debería cambiarla).
   - **Nombre completo**: Nombre y apellidos.
   - **Rol**: Selecciona **Administrador** o **Vendedor**.
   - **Activo**: Marca si el usuario está activo.
3. Haz clic en **"Guardar"**.

### Diferencia entre roles

**Administrador**
- ✅ Acceso total a todos los módulos
- ✅ Crear/editar usuarios
- ✅ Modificar configuración del sistema
- ✅ Acceso completo a clientes, proveedores, categorías
- ✅ Todos los reportes y filtros avanzados
- ✅ Cierre de caja
- ✅ Gestión completa de productos (crear, editar, eliminar)

**Vendedor**
- ✅ Acceso a Punto de Venta (POS)
- ✅ Registrar y ver gastos/egresos
- ✅ Ver/crear/editar clientes (no eliminar)
- ✅ Ver productos (solo lectura, no puede editar)
- ✅ Ver sus propias ventas en la lista de ventas
- ❌ No acceso a reportes
- ❌ No acceso a cierre de caja
- ❌ No puede gestionar proveedores ni categorías
- ❌ No puede editar ni eliminar productos

### Editar usuario

1. Haz clic en el ícono de **lápiz**.
2. Modifica los datos necesarios.
3. Para cambiar la contraseña, ingresa una nueva; si no, déjalo en blanco.
4. Haz clic en **"Guardar"**.

### Desactivar un usuario

- Edita el usuario y desmarca la casilla **"Activo"**.
- Los usuarios inactivos no pueden iniciar sesión.

### Eliminar usuario

- Haz clic en el ícono de **papelera**.
- **Advertencia**: No puedes eliminar usuarios con ventas o compras registradas.

---

## 15. Recuperación de contraseña

Si olvidaste tu contraseña, sigue estos pasos:

### Solicitar restablecimiento

1. En la pantalla de inicio de sesión, haz clic en **"¿Olvidaste tu contraseña?"**.
2. Ingresa tu **email** o **nombre de usuario** registrado en el sistema.
3. Haz clic en **"Generar token de recuperación"**.

**IMPORTANTE**: En la versión actual (desarrollo/XAMPP), el sistema **muestra el token directamente en pantalla**. NO envía correos electrónicos.

Verás un recuadro verde con la siguiente información:
```
✓ Token generado exitosamente

IMPORTANTE: Este sistema NO envía emails (modo desarrollo).

COPIA Y PEGA este enlace en tu navegador:

http://localhost/inventario/public/reset.php?token=abc123def456...

O copia solo el token:
abc123def456...

El token expirará en 1 hora.
```

**Consejo**: Usa el botón derecho del ratón para copiar el enlace completo.

### Restablecer contraseña

**Opción 1: Usar el enlace directo**
1. Copia el enlace completo que aparece en pantalla (ejemplo: `reset.php?token=abc123...`).
2. Pégalo en la barra de direcciones de tu navegador y presiona Enter.
3. Ingresa tu **nueva contraseña**.
4. Haz clic en **"Cambiar contraseña"**.
5. Inicia sesión con la nueva contraseña.

**Opción 2: Ingresar manualmente**
1. Ve a la página de reset: `http://localhost/inventario/public/reset.php`.
2. En la URL, agrega `?token=` seguido del token que copiaste.
3. Presiona Enter y continúa con el paso 3 de la Opción 1.

**Notas importantes**:
- Los tokens expiran en **1 hora** por seguridad.
- Una vez usado, el token se elimina automáticamente.
- Si el enlace no funciona, solicita un nuevo token.

### ¿Por qué no recibo emails?

El sistema actual está configurado para desarrollo local (XAMPP) y **no envía correos electrónicos**. Para habilitar el envío de emails en producción, el administrador del sistema debe:

1. Configurar un servidor SMTP (Gmail, SendGrid, etc.).
2. Modificar el archivo `forgot.php` para usar una librería de email como PHPMailer.
3. Reemplazar la línea que muestra el token por código que envíe el email.

Si necesitas esta funcionalidad, contacta al administrador técnico del sistema.

---

## 16. Permisos por rol

Esta tabla resume los permisos de cada rol en el sistema:

| Módulo | Administrador | Vendedor |
|--------|---------------|----------|
| **Dashboard** | ✅ Completo | ✅ Completo |
| **Punto de Venta (POS)** | ✅ Vender y facturar | ✅ Vender y facturar |
| **Productos** | ✅ Ver, crear, editar, eliminar | 👁️ Solo ver |
| **Categorías** | ✅ Gestión completa | ❌ Sin acceso |
| **Proveedores** | ✅ Gestión completa | ❌ Sin acceso |
| **Clientes** | ✅ Ver, crear, editar, eliminar | ✅ Ver, crear, editar |
| **Compras** | ✅ Gestión completa | ❌ Sin acceso |
| **Gastos/Egresos** | ✅ Ver, crear, editar, eliminar | ✅ Ver, crear, editar, eliminar |
| **Facturas** | ✅ Gestión completa | ✅ Gestión completa |
| **Cierre de Caja** | ✅ Realizar cierres | ❌ Sin acceso |
| **Reportes** | ✅ Todos los reportes | ❌ Sin acceso |
| **Configuración** | ✅ Modificar | ❌ Sin acceso |
| **Usuarios** | ✅ Gestión completa | ❌ Sin acceso |
| **Lista de Ventas** | ✅ Ver todas las ventas | ✅ Solo sus propias ventas |

**Notas importantes**:
- Los vendedores pueden registrar gastos operativos del día (útil para cajas chicas).
- Los vendedores solo ven sus propias ventas en el historial, no las de otros usuarios.
- Los vendedores pueden crear clientes nuevos mientras realizan ventas.
- Los productos en modo lectura permiten a los vendedores consultar precios y stock sin modificarlos.

---

## 17. Preguntas frecuentes

### ¿Cómo cambio mi contraseña?

**Si recuerdas tu contraseña actual**: Actualmente debes solicitarlo al administrador. En futuras versiones habrá una opción en el perfil de usuario.

**Si olvidaste tu contraseña**: Usa la función "Recuperar contraseña" desde la pantalla de login (ver sección 13).

### ¿Por qué no recibo el email de recuperación?

El sistema actual (XAMPP/desarrollo) **NO envía emails**. El token de recuperación se muestra directamente en pantalla después de solicitarlo. Copia el enlace completo que aparece y pégalo en tu navegador.

En un entorno de producción, el administrador debe configurar el envío de emails.

### ¿Puedo cancelar una venta?

No directamente desde la interfaz. Contacta al administrador para ajustes en la base de datos.

### ¿Qué hago si un producto no aparece en el POS?

Verifica que:
- El producto esté marcado como **activo**.
- El código esté escrito correctamente.
- Tenga stock disponible (si está en 0, puedes venderlo pero aparecerá en negativo).

### ¿Por qué no veo el módulo de clientes?

Los **vendedores SÍ tienen acceso** al módulo de clientes (pueden ver, crear y editar). Si no lo ves, verifica tu rol con el administrador.

Solo los administradores pueden **eliminar** clientes.

### ¿Cómo exporto datos a Excel?

Los reportes tienen botones **"Exportar CSV"**. Abre el archivo CSV con Excel para analizar los datos.

### ¿Puedo usar el sistema en mi celular?

Sí, el sistema es **responsivo**. En dispositivos móviles:
- Usa el ícono de **hamburguesa** (≡) arriba a la izquierda para abrir el menú.
- Las tablas se desplazan horizontalmente para ver todas las columnas.
- Los botones se adaptan al tamaño de pantalla.

### ¿Cómo imprimo tickets y facturas?

Al finalizar una venta o crear una factura, se abre automáticamente la vista de impresión. Usa la opción de imprimir de tu navegador (Ctrl+P o Cmd+P).

### ¿Qué navegador debo usar?

Recomendamos **Google Chrome** o **Mozilla Firefox** actualizados para mejor compatibilidad.

### ¿Los datos se guardan automáticamente?

- Las ventas, compras y productos se guardan al hacer clic en "Guardar".
- El carrito del POS se guarda automáticamente en tu navegador (localStorage).
- Si cierras el navegador sin guardar una compra o venta, se perderá (excepto el carrito del POS).

### ¿Puedo tener varias sesiones abiertas?

Sí, puedes abrir el sistema en varias pestañas o dispositivos con el mismo usuario, pero ten cuidado de no hacer cambios conflictivos simultáneamente.

### ¿Puedo generar una factura para una venta antigua?

Sí, ve al módulo **Facturas** y usa la opción **"Generar Factura desde Venta"**. Busca la venta por número, cliente o fecha, y genera la factura. El sistema verifica que la venta no tenga ya una factura asociada.

### ¿Qué pasa si genero una factura dos veces para la misma venta?

El sistema no lo permite. Cada venta solo puede tener UNA factura asociada. Si intentas facturar una venta que ya tiene factura, verás un mensaje de error.

### ¿Los gastos/egresos afectan el inventario?

No, los gastos son registros financieros que no afectan el stock de productos. Solo las ventas y compras modifican el inventario.

### ¿Cómo sé si mi cierre de caja está correcto?

El sistema muestra un indicador de color:
- 🟢 Verde: Diferencia de $0 (perfecto).
- 🟡 Amarillo: Diferencia pequeña entre -$10 y +$10 (aceptable).
- 🔴 Rojo: Diferencia mayor a $10 (requiere revisión).

### ¿Los vendedores pueden ver las ventas de otros vendedores?

No, los vendedores solo ven sus propias ventas en el historial. Los administradores ven todas las ventas.

### ¿Puedo editar un cierre de caja después de guardarlo?

No, los cierres de caja son registros contables permanentes y no se pueden editar una vez guardados. Solo puedes verlos e imprimirlos.

---

## Soporte técnico

Si tienes problemas técnicos o dudas no resueltas en este manual:
- Contacta al administrador del sistema.
- Revisa el archivo `docs/SISTEMA.md` para información técnica detallada.
- Limpia la caché del navegador (Ctrl+F5) si experimentas problemas de visualización.

---

**Fin del Manual de Usuario**

© 2025 - Sistema de Inventario y Ventas
