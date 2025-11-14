Sistema de ventas - Inventario (PHP + MySQL + JS)

Este proyecto es un sistema de inventario y ventas listo para usar sobre XAMPP (Windows). Incluye:

- Aplicación PHP con autenticación por roles (admin/seller)
- Punto de Venta (POS), compras, productos, clientes, facturación y reportes
- Diseño responsivo y formato de moneda configurable

Documentación completa

Consulta el documento detallado del sistema en:

- docs/SISTEMA.md

Instalación rápida (XAMPP / Windows)

1. Copia el proyecto en `d:/xampp/htdocs/inventario`.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Crea la base de datos ejecutando `schema.sql` en MySQL (phpMyAdmin o consola).
4. Configura las credenciales en `config.php` (host, usuario, contraseña, base).
5. Abre `http://localhost/inventario/public/`.

Notas

- Reemplaza el hash de la contraseña del usuario `admin` en `schema.sql` por un hash bcrypt real antes de producción.
- El archivo `schema.sql` refleja el estado FINAL de la base de datos, incluyendo `invoices`, `password_resets` y la relación `sales.invoice_id`.