# ecomPruebas - Plataforma de Integración Redsys

Plataforma de pruebas y demostración para integración con la pasarela de pagos **Redsys** (BBVA Payments). Soporta múltiples métodos de pago y flujos de integración con administración completa de operaciones y usuarios.

## 🎯 Características

### Métodos de Pago
- **Bizum** - Pagos instantáneos vía Real-Time Pay (RTP) con verificación previo
- **PayGold** - Integraciones específicas PayGold
- **Tarjeta de Crédito** - Pagos mediante tarjeta (redirección y REST)
- **Transferencia Bancaria** - Transferencias directas

### Flujos de Integración
- **REST API** - Integración directa con APIs REST de Redsys
- **Redirección** - Redirección a pasarela Redsys (fallback)
- **Notificaciones** - Webhooks de resultado de operaciones

### Seguridad
- Autenticación de usuarios con sesiones
- Soporte **SHA256** y **SHA512** para firmas
- Gestión de credenciales segura
- Múltiples entornos (Pruebas/Producción)

### Administración
- **Panel de Control** - Dashboard administrativo
- **Gestión de Usuarios** - Crear y administrar usuarios
- **Gestión de Comercios** - Configuración de plantillas por comercio
- **Gestión de Servicios** - Definir servicios disponibles
- **Gestión de Formularios** - Crear formularios personalizados
- **Histórico de Operaciones** - Auditoría completa de transacciones

## 📁 Estructura de Carpetas

```
ecompruebas/
├── admin/                          # Interfaz administrativa
│   ├── configuracion_comercios.php # Gestión de comercios
│   ├── formularios.php             # Gestión de formularios
│   ├── servicios.php               # Gestión de servicios
│   └── usuarios.php                # Gestión de usuarios
├── api/                            # APIs backend
│   ├── verificar_rtp_bizum.php     # Verificar RTP Bizum
│   ├── enviar_rest_bizum.php       # Pago REST Bizum
│   ├── enviar_redireccion_bizum.php # Pago redirección Bizum
│   ├── enviar_rest_redsys.php      # Pago REST genérico
│   ├── enviar_rest_autorizacion.php # Autorización previa
│   ├── calcular_firma_redsys.php   # Cálculo de firmas
│   └── ...                          # Otras APIs
├── formularios/redsys/             # Formularios de pago
│   ├── bizum.php                   # Formulario Bizum
│   ├── paygold.php                 # Formulario PayGold
│   ├── redireccion.php             # Formulario redirección
│   ├── rest.php                    # Formulario REST genérico
│   └── ...                          # Otros formularios
├── libs/                           # Librerías externas
│   ├── redsys/
│   │   ├── apiRedsys.php           # Librería Redsys
│   │   ├── ApiRedsysREST/          # APIs REST Redsys
│   │   └── signatureUtils512/      # Generador SHA512
│   └── ...                          # Otras librerías
├── config/                         # Configuración
│   ├── app.php                     # Configuración general
│   └── db.php                      # Configuración base datos
├── includes/                       # Componentes reutilizables
│   ├── auth.php                    # Autenticación
│   ├── header.php                  # Encabezado
│   ├── sidebar.php                 # Barra lateral
│   └── footer.php                  # Pie de página
├── css/                            # Estilos CSS
├── js/                             # JavaScript
│   ├── redsys-bizum.js             # Lógica Bizum
│   ├── redsys-paygold.js           # Lógica PayGold
│   ├── redsys-rest.js              # Lógica REST
│   └── ...                          # Otros scripts
├── logs/                           # Archivos de log
├── resultado/                      # Páginas de resultado
│   ├── ok.php                      # Resultado exitoso
│   └── ko.php                      # Resultado fallido
├── servicios/                      # Servicios de negocio
│   ├── historico.php               # Histórico de operaciones
│   └── ver.php                     # Ver detalles
├── index.php                       # Página de inicio
├── login.php                       # Formulario de login
├── logout.php                      # Cerrar sesión
├── dashboard.php                   # Panel de control
├── cambiar_password.php            # Cambiar contraseña
└── crear_admin.php                 # Script crear admin

```

## 🚀 Instalación

### Requisitos
- PHP 7.4+ (recomendado 8.0+)
- MySQL 5.7+ o MariaDB
- OpenSSL (para firmas HMAC)
- cURL (para REST APIs)

### Pasos

1. **Clonar repositorio**
```bash
git clone <repositorio>
cd ecompruebas
```

2. **Configurar base de datos**
```bash
# Crear base de datos
mysql -u root -p < database.sql
```

3. **Configurar credenciales**
Editar `config/db.php`:
```php
$host = 'localhost';
$db = 'ecompruebas';
$user = 'root';
$pass = 'password';
```

4. **Crear usuario administrador**
```bash
php crear_admin.php
```

5. **Configurar servidor web**
```apache
<VirtualHost *:80>
    ServerName ecompruebas.local
    DocumentRoot /xampp/htdocs/ecompruebas
    <Directory /xampp/htdocs/ecompruebas>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## ⚙️ Configuración

### Credenciales Redsys
En el panel administrativo, configurar por cada comercio:
- **Código de Comercio (FUC)** - Identificador único
- **Terminal** - Número de terminal
- **Contraseña** - Clave para firmas
- **Entorno** - Pruebas (SIS-T) o Producción (SIS)

### Métodos de Pago
Cada formulario permite seleccionar:
- **Método de firma**: SHA256 o SHA512
- **Flujo de integración**: REST o Redirección
- **Parámetros específicos**: Según método de pago

## 📋 Métodos de Pago Soportados

### 1. Bizum
**Archivos**:
- Formulario: `formularios/redsys/bizum.php`
- JavaScript: `js/redsys-bizum.js`
- APIs: `api/verificar_rtp_bizum.php`, `api/enviar_rest_bizum.php`, `api/enviar_redireccion_bizum.php`

**Características**:
- Verificación RTP previo (comprobación de activación)
- Pago REST directo para clientes activados
- Redirección a gateway como fallback
- Notificaciones de resultado

**Flujo**:
1. Verificar si cliente tiene Bizum/RTP activado
2. Enviar pago (REST o redirección)
3. Cliente autentica en app bancaria
4. Recibir notificación de resultado

### 2. PayGold
**Archivos**:
- Formulario: `formularios/redsys/paygold.php`
- JavaScript: `js/redsys-paygold.js`

**Características**:
- Pagos con billetera electrónica PayGold
- Integración específica según operador
- Soporte REST y redirección

### 3. Redirección Genérica
**Archivos**:
- Formulario: `formularios/redsys/redireccion.php`
- JavaScript: `js/redsys-redireccion.js`

**Características**:
- Redirección a pasarela Redsys
- Soporta múltiples métodos de pago
- Interfaz estándar de Redsys

### 4. REST Genérico
**Archivos**:
- Formulario: `formularios/redsys/rest.php`
- JavaScript: `js/redsys-rest.js`

**Características**:
- Integración REST directa
- Control total del flujo
- Ideal para integraciones automatizadas

## 🔐 Seguridad

### Firmas Digitales
El sistema soporta dos algoritmos:

**SHA256 (HMAC_SHA256_V1)**
```php
$signature = hash_hmac('sha256', $data, $key, true);
$signature_base64 = base64_encode($signature);
```

**SHA512 (HMAC_SHA512_V2)**
```php
$signature = hash_hmac('sha512', $data, $key, true);
$signature_base64 = base64_encode($signature);
```

### Validación
- Todas las solicitudes se firman antes de enviar
- Todas las respuestas se validan con firma
- Credenciales no se almacenan en logs

## 📊 Base de Datos

### Tabla: `historico_operaciones`
Almacena todas las transacciones con:
- Datos del comercio
- Parámetros enviados (JSON)
- Respuesta de Redsys (JSON)
- Estado de la transacción
- Código y descripción de resultado

**Campos principales**:
```sql
CREATE TABLE historico_operaciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    servicio_id INT,
    formulario_id INT,
    usuario_id INT,
    env ENUM('SIS-T', 'SIS'),
    action VARCHAR(100),
    order_id VARCHAR(12),
    merchant_code VARCHAR(9),
    terminal INT,
    transaction_type VARCHAR(10),
    currency VARCHAR(3),
    amount INT,
    amount_display VARCHAR(20),
    signature_type ENUM('SHA256', 'SHA512'),
    signature_version VARCHAR(20),
    status VARCHAR(20),
    result_code VARCHAR(4),
    result_text VARCHAR(255),
    request_json JSON,
    response_json JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## 🧪 Testing

### Datos de Prueba (Entorno SIS-T)

**Teléfono Bizum**: `+34700000000`

**RTP Check por importe**:
- 0-10 céntimos → ✅ Bizum OK, RTP OK
- 10-15 céntimos → ✅ Bizum OK, RTP ❌
- >15 céntimos → ❌ Bizum KO

**Pago por importe**:
- 0-5 céntimos → ✅ Éxito (código 0000)
- 5-10 céntimos → ❌ Error auth RTP (0184)
- 10-15 céntimos → ❌ No implementado (9800)
- >15 céntimos → ❌ Ordenante no encontrado (9800)

### Flujo de Prueba Bizum
1. Acceder a `/formularios/redsys/bizum.php`
2. Seleccionar comercio de prueba (SIS-T)
3. Ingresar teléfono: `+34700000000`
4. Ingresar importe: `0.08€` (RTP OK)
5. Verificar RTP
6. Seleccionar flujo (REST o Redirección)
7. Enviar pago
8. Revisar resultado en histórico de operaciones

## 📚 Documentación

### APIs

#### `/api/verificar_rtp_bizum.php`
Verifica si un cliente tiene Bizum/RTP activado.

**Entrada**:
```json
{
  "Ds_Merchant_MerchantCode": "999008881",
  "Ds_Merchant_Terminal": 871,
  "Ds_Merchant_Order": "202406010001",
  "Ds_Merchant_Amount": 8,
  "Ds_Merchant_Bizum_MobileNumber": "+34700000000",
  "env": "SIS-T",
  "signature_type": "SHA256",
  "secret": "contraseña"
}
```

**Salida**:
```json
{
  "rtp_response": {
    "Ds_RtpStatus": "OK",
    "Ds_RtpResponse": "BIZ00000",
    "Ds_RtpDescription": "Operación autorizada"
  }
}
```

#### `/api/enviar_rest_bizum.php`
Envía un pago Bizum mediante REST API.

**Entrada**: Parámetros Bizum + datos de firma

**Salida**: Respuesta Redsys con estado y código de resultado

#### `/api/enviar_redireccion_bizum.php`
Genera URL de redirección a gateway Bizum.

**Entrada**: Parámetros Bizum + datos de firma

**Salida**:
```json
{
  "redirect_url": "https://sis.redsys.es/...",
  "endpoint": "https://sis.redsys.es/sis/realizarPago"
}
```

## 🔗 Notificaciones

### Webhook MerchantURL
Redsys notifica resultado a `Ds_Merchant_MerchantURL`:

**POST Request**:
```
Ds_MerchantParameters=<base64>
Ds_Signature=<base64>
Ds_SignatureVersion=HMAC_SHA256_V1
```

**Procesar en**: `resultado/notificacion_redsys.php`

## 📄 Licencia

Proyecto de demostración para integración con Redsys BBVA Payments.

## 👥 Contacto

Para soporte o reportar issues, contactar al equipo de desarrollo.

---

**Última actualización**: Junio 2026
**Versión**: 2.0 (con soporte Bizum)
