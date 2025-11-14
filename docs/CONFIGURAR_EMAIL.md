# Cómo configurar el envío de emails en producción

Este documento explica cómo habilitar el envío real de correos electrónicos para la recuperación de contraseñas.

## Estado actual

El sistema en su configuración actual (desarrollo/XAMPP) **NO envía correos electrónicos**. En su lugar, muestra el token de recuperación directamente en pantalla en `forgot.php`.

## Opciones para habilitar emails

### Opción 1: Usar PHPMailer (Recomendado)

PHPMailer es una librería popular y fácil de usar para enviar emails desde PHP.

#### Instalación

```bash
composer require phpmailer/phpmailer
```

Si no tienes Composer, descarga PHPMailer desde: https://github.com/PHPMailer/PHPMailer

#### Configuración con Gmail

1. Crea un archivo `src/email.php`:

```php
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // o ruta a PHPMailer

function send_reset_email($to_email, $to_name, $token) {
    $mail = new PHPMailer(true);
    
    try {
        // Configuración SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tu-email@gmail.com'; // TU EMAIL
        $mail->Password = 'tu-app-password';     // APP PASSWORD de Google
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Remitente y destinatario
        $mail->setFrom('tu-email@gmail.com', 'Sistema de Inventario');
        $mail->addAddress($to_email, $to_name);
        
        // Contenido
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'Recuperación de contraseña';
        
        $reset_url = 'http://tu-dominio.com/public/reset.php?token=' . $token;
        
        $mail->Body = "
            <h2>Recuperación de contraseña</h2>
            <p>Hola {$to_name},</p>
            <p>Recibimos una solicitud para restablecer tu contraseña.</p>
            <p>Haz clic en el siguiente enlace para crear una nueva contraseña:</p>
            <p><a href='{$reset_url}'>{$reset_url}</a></p>
            <p>Este enlace expirará en 1 hora.</p>
            <p>Si no solicitaste este cambio, ignora este mensaje.</p>
        ";
        
        $mail->AltBody = "Recupera tu contraseña usando este enlace: {$reset_url}";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar email: {$mail->ErrorInfo}");
        return false;
    }
}
```

2. Modifica `public/forgot.php`, reemplaza estas líneas:

```php
// ANTES (líneas 21-23):
$info = 'Token generado (en producción se enviaría por email): ' . $token . '\nUse el enlace: reset.php?token=' . $token;

// DESPUÉS:
require_once __DIR__ . '/../src/email.php';
if(send_reset_email($email, $u['name'] ?? 'Usuario', $token)){
    $info = 'Se ha enviado un email con instrucciones para restablecer tu contraseña.';
} else {
    $err = 'Error al enviar el email. Contacta al administrador.';
}
```

#### Configurar App Password en Gmail

1. Ve a tu cuenta de Google: https://myaccount.google.com/
2. Seguridad → Verificación en dos pasos (debes habilitarla)
3. Contraseñas de aplicaciones
4. Genera una nueva contraseña para "Correo"
5. Copia el código de 16 dígitos
6. Úsalo en `$mail->Password`

### Opción 2: Usar SendGrid

SendGrid ofrece un plan gratuito con 100 emails/día.

1. Regístrate en: https://sendgrid.com/
2. Obtén tu API Key
3. Instala: `composer require sendgrid/sendgrid`
4. Código ejemplo:

```php
<?php
require 'vendor/autoload.php';

function send_reset_email($to_email, $to_name, $token) {
    $email = new \SendGrid\Mail\Mail(); 
    $email->setFrom("tu-email@tudominio.com", "Sistema Inventario");
    $email->setSubject("Recuperación de contraseña");
    $email->addTo($to_email, $to_name);
    
    $reset_url = 'http://tu-dominio.com/public/reset.php?token=' . $token;
    $html_content = "<p>Usa este enlace: <a href='{$reset_url}'>Restablecer contraseña</a></p>";
    
    $email->addContent("text/html", $html_content);
    
    $sendgrid = new \SendGrid('TU_SENDGRID_API_KEY');
    try {
        $response = $sendgrid->send($email);
        return $response->statusCode() == 202;
    } catch (Exception $e) {
        error_log('SendGrid error: ' . $e->getMessage());
        return false;
    }
}
```

### Opción 3: Usar función mail() de PHP (No recomendado)

Solo funciona si tu servidor tiene un MTA configurado (Postfix, Sendmail).

```php
function send_reset_email($to_email, $to_name, $token) {
    $reset_url = 'http://tu-dominio.com/public/reset.php?token=' . $token;
    $subject = 'Recuperación de contraseña';
    $message = "Usa este enlace para restablecer tu contraseña:\n{$reset_url}";
    $headers = "From: Sistema Inventario <noreply@tudominio.com>\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    return mail($to_email, $subject, $message, $headers);
}
```

**Problema**: La función `mail()` no funciona en XAMPP por defecto y muchos servidores la bloquean por spam.

## Pruebas

Después de configurar, prueba:

1. Ve a `forgot.php`
2. Ingresa un email válido registrado
3. Verifica que el email llegue
4. Haz clic en el enlace del email
5. Cambia la contraseña
6. Inicia sesión

## Seguridad

- **NUNCA** pongas credenciales SMTP directamente en el código
- Usa variables de entorno o un archivo `config_email.php` fuera del directorio público
- Agrega `config_email.php` al `.gitignore`
- Limita intentos de recuperación (máximo 3 por hora)
- Registra en logs los intentos de recuperación

## Solución de problemas

**Gmail bloquea el login**
- Usa App Passwords, no tu contraseña normal
- Habilita "Acceso de apps menos seguras" (no recomendado)

**Emails van a spam**
- Usa un dominio verificado
- Configura SPF/DKIM records en tu DNS
- Usa servicios profesionales (SendGrid, Mailgun, Amazon SES)

**Error "Could not connect to SMTP host"**
- Verifica firewall/antivirus
- Comprueba puerto (587 para TLS, 465 para SSL)
- Verifica que tu hosting permita conexiones SMTP salientes

## Recomendación para producción

Para un sistema en producción, usa:
1. **SendGrid** o **Amazon SES** (más confiables)
2. Plantillas HTML profesionales
3. Rate limiting (limitar intentos)
4. Logs de todos los emails enviados
5. Confirmación de email al registrarse

---

**Nota**: Para desarrollo/pruebas, el sistema actual (mostrar token en pantalla) es suficiente.
