# Simple Checkout Chile

Plugin de WordPress/WooCommerce que simplifica el proceso de checkout con opciones específicas para el mercado chileno.

## Descripción

Simple Checkout Chile es un plugin diseñado para facilitar el proceso de compra en tiendas WooCommerce, ofreciendo un checkout simplificado con opciones para clientes persona y empresa, retiro local y despacho a comunas específicas de Chile.

## Características Principales

### ✅ Checkout Simplificado
- Formulario de checkout reducido con solo los campos esenciales
- Interfaz intuitiva y fácil de usar
- Compatible con todos los métodos de pago de WooCommerce (WebPay, etc.)

### 👤 Opciones de Cliente
- **Persona**: Formulario simplificado con datos básicos del comprador
- **Empresa**: Campos adicionales para facturación empresarial (Razón Social, RUT, Giro, etc.)
- Selector visible para cambiar entre Persona y Empresa

### 📦 Opciones de Entrega
- **Retiro Local**: Sin costo adicional
- **Despacho**: Con costo configurable por comuna
- **Envío Gratis**: Automático al superar el monto configurado (por defecto $15.000)

### 🏙️ Gestión de Comunas
- Comunas habilitadas por defecto: Huechuraba, Las Condes, Providencia, Ñuñoa, La Reina
- Posibilidad de agregar/eliminar comunas desde el panel de administración
- Costo de envío configurable por comuna

### 📋 Datos del Destinatario
- Campos independientes para el destinatario del envío
- No reemplazan ni duplican los datos del comprador
- Solo se solicitan cuando se selecciona la opción de despacho

### ✔️ Validaciones
- Validación de RUT chileno con dígito verificador
- Formato automático de RUT (12.345.678-9)
- Validación de campos obligatorios según tipo de cliente
- Validación de teléfonos chilenos

### 📊 Integración con WooCommerce
- Todos los datos se guardan en las órdenes de WooCommerce
- Información visible en el panel de administración de pedidos
- Datos incluidos en los emails de confirmación
- Compatible con reportes y exportaciones de WooCommerce

## Requisitos Técnicos

- **WordPress**: 6.0 o superior
- **PHP**: 8.2 o superior
- **WooCommerce**: 7.0 o superior
- **MySQL**: 5.7 o superior

## Instalación

1. Crea la carpeta `simple-checkout-chile` dentro de `wp-content/plugins/`.
2. Copia todos los archivos que ves en esta respuesta respetando la estructura de carpetas.
3. Ve a WordPress Admin > Plugins y activa **Simple Checkout Chile**.
4. Ve a **Checkout Chile** en el menú de administración para configurar.

## Estructura del Plugin

```text
simple-checkout-chile/
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── checkout.css
│   └── js/
│       ├── admin.js
│       └── checkout.js
├── includes/
│   ├── admin/
│   │   ├── class-scc-admin-settings.php
│   │   └── class-scc-admin-comunas.php
│   ├── frontend/
│   │   ├── class-scc-checkout-fields.php
│   │   ├── class-scc-shipping-methods.php
│   │   └── class-scc-order-handler.php
│   └── class-scc-helpers.php
├── languages/
│   └── simple-checkout-chile.pot
├── simple-checkout-chile.php
└── README.md