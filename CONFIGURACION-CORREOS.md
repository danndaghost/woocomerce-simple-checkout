# Configuración de Correos - Checkout Dulcepola

## Problema: No llegan los correos de WooCommerce

### Posibles causas y soluciones:

#### 1. Configuración del servidor de correo
WordPress por defecto usa la función `mail()` de PHP que puede no funcionar correctamente en algunos servidores.

**Solución recomendada: Instalar un plugin SMTP**

Plugins recomendados:
- **WP Mail SMTP** (Recomendado)
- **Easy WP SMTP**
- **Post SMTP**

#### 2. Verificar configuración de WooCommerce

1. Ve a **WooCommerce > Configuración > Correos electrónicos**
2. Verifica que los correos estén habilitados:
   - ✅ Nuevo pedido (para admin)
   - ✅ Pedido cancelado (para cliente)
   - ✅ Pedido fallido (para admin)
   - ✅ Pedido en espera (para cliente)
   - ✅ Pedido procesando (para cliente)
   - ✅ Pedido completado (para cliente)
   - ✅ Reembolsado (para cliente)

3. Configura las direcciones de correo:
   - **Dirección "Desde"**: Usa un correo del mismo dominio (ej: pedidos@tudulcepola.cl)
   - **Nombre "Desde"**: Dulcepola

#### 3. Verificar que los correos no estén en SPAM

- Revisa la carpeta de SPAM/Correo no deseado
- Si los correos llegan a SPAM, necesitas configurar SMTP

#### 4. Plugin de prueba de correos

Instala **Check Email** o **WP Mail Logging** para:
- Ver todos los correos que envía WordPress
- Probar el envío de correos
- Diagnosticar problemas

#### 5. Configuración SMTP recomendada (WP Mail SMTP)

**Para Gmail:**
```
SMTP Host: smtp.gmail.com
Puerto: 465 (SSL) o 587 (TLS)
Encriptación: SSL o TLS
Usuario: tu-correo@gmail.com
Contraseña: Contraseña de aplicación de Google
```

**Para Outlook/Hotmail:**
```
SMTP Host: smtp-mail.outlook.com
Puerto: 587
Encriptación: TLS
Usuario: tu-correo@outlook.com
Contraseña: Tu contraseña
```

**Para hosting con cPanel:**
```
SMTP Host: mail.tudominio.cl
Puerto: 465 (SSL) o 587 (TLS)
Encriptación: SSL o TLS
Usuario: pedidos@tudominio.cl
Contraseña: La contraseña del correo
```

#### 6. Funcionalidad del plugin Checkout Dulcepola

El plugin **AUTOMÁTICAMENTE**:
- ✅ Envía correo de pedido al cliente (correo de facturación)
- ✅ Envía copia al destinatario si es diferente (solo en despachos a domicilio)
- ✅ Incluye toda la información de empresa y destinatario en el correo

**Correos que se envían:**
- Al cliente (billing_email)
- Al destinatario (destinatario_correo) - si es diferente y hay despacho
- Al administrador de la tienda

### Test de correos

1. Instala el plugin **Check Email** o **WP Mail Logging**
2. Realiza un pedido de prueba
3. Verifica en el plugin si el correo se intentó enviar
4. Si aparece pero no llega, el problema es de configuración SMTP
5. Si no aparece, el problema es de WooCommerce

### Contacto de soporte

Si después de revisar estas opciones los correos siguen sin llegar, contacta a:
- **Desarrollador**: Daniel Araneda Hernández
- **Email**: daniel.araneda.h@gmail.com
