# GISSAP — Gestión Integral de Servicios y Seguridad del Paciente

Sistema hospitalario desarrollado en PHP, MySQL, HTML, CSS y JavaScript.
Permite gestionar pacientes, citas médicas, farmacia, urgencias y administración.

---

## Tecnologías utilizadas

- PHP 8.2
- MySQL 8.0
- HTML5 + CSS3 + JavaScript
- XAMPP (entorno local)
- FPDF (generación de PDFs)
- PHPMailer (envío de correos)

---

## Requisitos

- XAMPP instalado (versión 5.2.1 o superior)
- PHP 8.2+
- MySQL 8.0+
- Conexión a internet (para correos y geolocalización)

---

## Instalación

### 1. Clonar o copiar el proyecto

Coloca la carpeta `gissap` dentro de:

C:/xampp/htdocs/gissap

### 2. Importar la base de datos

1. Inicia XAMPP y activa **Apache** y **MySQL**
2. Abre **phpMyAdmin** en `http://localhost/phpmyadmin`
3. Crea una base de datos llamada `gissap`
4. Ve a la pestaña **Importar**
5. Selecciona el archivo `sql/gissap.sql`
6. Haz clic en **Importar**

### 3. Configurar el correo electrónico

Abre `includes/mailer.php` y cambia:
```php
$mail->Username = 'TU_CORREO@gmail.com';
$mail->Password = 'TU_CONTRASEÑA_DE_APLICACION';
$mail->setFrom('TU_CORREO@gmail.com', 'GISSAP');
```

Para obtener la contraseña de aplicación de Gmail:
1. Ve a myaccount.google.com
2. Seguridad → Verificación en 2 pasos → Contraseñas de aplicación
3. Genera una contraseña para "Correo"

### 4. Abrir el sistema

Abre tu navegador y ve a:

http://localhost/gissap

---

## Credenciales por defecto

### Administrador
- **Usuario:** admin
- **Contraseña:** Admin1234
- **Acceso:** http://localhost/gissap/admin

> ⚠️ Cambia la contraseña del admin después de instalar.

### Paciente
Regístrate desde la pantalla principal en "Registrarme como paciente".

---

## Módulos del sistema

### Paciente

| Módulo | Descripción |
|--------|-------------|
| Registro | Alta de paciente con datos personales |
| Dashboard | Panel principal con resumen de citas |
| Mis citas | Agendar, cancelar y descargar PDF de citas |
| Farmacia | Agendar recogida de medicamentos |
| Urgencias | Solicitar ambulancia con geolocalización |
| Perfil | Ver datos personales y solicitar baja |

### Administrador

| Módulo | Descripción |
|--------|-------------|
| Dashboard | Resumen general del sistema |
| Pacientes | Ver, dar de baja y reactivar pacientes |
| Citas | Gestionar estados de citas médicas y farmacia |
| Bajas | Historial de bajas por motivo |
| Urgencias | Ver alertas activas con Google Maps |

---

## Estructura del proyecto

gissap/
├── index.php              # Login
├── registro.php           # Registro de paciente
├── dashboard.php          # Panel del paciente
├── perfil.php             # Perfil del paciente
├── citas.php              # Módulo de citas
├── farmacia.php           # Módulo de farmacia
├── urgencias.php          # Módulo de urgencias
├── README.md              # Este archivo
├── admin/
│   ├── index.php          # Login y dashboard admin
│   ├── pacientes.php      # Gestión de pacientes
│   ├── citas.php          # Gestión de citas
│   ├── bajas.php          # Historial de bajas
│   └── urgencias.php      # Gestión de urgencias
├── api/
│   ├── check_horario.php  # Verificación de horarios
│   └── generar_pdf.php    # Generación de PDFs
├── includes/
│   ├── auth.php           # Autenticación y sesiones
│   ├── db.php             # Conexión a base de datos
│   ├── mailer.php         # Envío de correos
│   ├── PHPMailer.php      # Librería PHPMailer
│   ├── SMTP.php           # Librería PHPMailer SMTP
│   ├── Exception.php      # Librería PHPMailer Exception
│   └── fpdf/              # Librería FPDF
├── assets/
│   ├── css/
│   │   ├── style.css      # Estilos globales
│   │   ├── auth.css       # Estilos login/registro
│   │   ├── dashboard.css  # Estilos dashboard
│   │   ├── citas.css      # Estilos citas
│   │   ├── farmacia.css   # Estilos farmacia
│   │   ├── urgencias.css  # Estilos urgencias
│   │   ├── perfil.css     # Estilos perfil
│   │   ├── registro.css   # Estilos registro
│   │   └── admin.css      # Estilos panel admin
│   ├── js/                # Scripts JavaScript
│   └── img/               # Imágenes
└── sql/
└── gissap.sql         # Script de la base de datos

---

## Notas importantes

- El sistema corre en entorno local con XAMPP
- Los correos se envían desde una cuenta Gmail configurada en `includes/mailer.php`
- La geolocalización en urgencias requiere permiso del navegador y conexión a internet
- El horario `11:30` cancelado libera el espacio para otro paciente
- La contraseña del admin por defecto es `Admin1234` — **cámbiala antes de usar**
- Los horarios ocupados se bloquean automáticamente en tiempo real

---

## Flujo del sistema

Registro/Login
└── Dashboard del paciente
├── Mis citas → Agendar → PDF + Correo automático
├── Farmacia → Agendar → PDF + Correo automático
└── Urgencias → Alerta con geolocalización → Admin notificado
Admin
├── Ver pacientes → Dar baja / Reactivar
├── Gestionar citas → Cambiar estado
├── Bajas → Historial completo
└── Urgencias → Ver en Google Maps → Marcar atendida

---

## Desarrollado con

**PHP** + **MySQL** + **XAMPP** + **FPDF** + **PHPMailer**

---

**GISSAP v1.0** — Sistema Hospitalario  
Gestión Integral de Servicios y Seguridad del Paciente