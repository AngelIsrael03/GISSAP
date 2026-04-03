CREATE DATABASE IF NOT EXISTS gissap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gissap;

-- ── Tabla de médicos ──────────────────────────────────
CREATE TABLE medicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    especialidad VARCHAR(100) NOT NULL,
    area ENUM('consulta','urgencias','hospitalizacion','farmacia') NOT NULL,
    activo TINYINT(1) DEFAULT 1
);

-- ── Tabla de pacientes ────────────────────────────────
CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(150) NOT NULL,
    curp VARCHAR(18) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    sexo ENUM('masculino','femenino','otro') NOT NULL,
    telefono VARCHAR(15),
    email VARCHAR(150),
    alergias TEXT,
    estatus ENUM('activo','baja') DEFAULT 'activo',
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Tabla de citas médicas ────────────────────────────
CREATE TABLE citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    medico_id INT NOT NULL,
    area ENUM('consulta','urgencias','hospitalizacion') NOT NULL,
    tipo ENUM('normal','urgente') NOT NULL,
    motivo TEXT,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estatus ENUM('pendiente','completada','cancelada') DEFAULT 'pendiente',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (medico_id) REFERENCES medicos(id),
    UNIQUE KEY horario_unico (medico_id, fecha, hora)
);

-- ── Tabla de citas de farmacia ────────────────────────
-- Nota: sin UNIQUE en horario para permitir reagendar canceladas
CREATE TABLE citas_farmacia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    cita_id INT,
    medicamento VARCHAR(200),
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estatus ENUM('pendiente','completada','cancelada') DEFAULT 'pendiente',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (cita_id) REFERENCES citas(id)
);

-- ── Tabla de urgencias ────────────────────────────────
CREATE TABLE urgencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    estatus_alerta VARCHAR(50) DEFAULT 'ambulancia_en_camino',
    latitud DECIMAL(10,8) NULL,
    longitud DECIMAL(11,8) NULL,
    direccion_aproximada VARCHAR(255) NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
);

-- ── Tabla de bajas ────────────────────────────────────
CREATE TABLE bajas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    motivo ENUM('termino_tratamiento','baja_voluntaria','transferencia','defuncion','cancelacion') NOT NULL,
    observaciones TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
);

-- ── Tabla de administradores ──────────────────────────
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Datos iniciales: médicos ──────────────────────────
INSERT INTO medicos (nombre, especialidad, area) VALUES
('Dr. Carlos Mendoza',   'Medicina General', 'consulta'),
('Dra. Laura Reyes',     'Pediatría',        'consulta'),
('Dr. Jorge Hernández',  'Urgencias',        'urgencias'),
('Dra. Ana Torres',      'Cardiología',      'consulta'),
('Dr. Luis Paredes',     'Traumatología',    'hospitalizacion');

-- ── Datos iniciales: admin ────────────────────────────
-- Usuario: admin | Contraseña: Admin1234
-- IMPORTANTE: cambiar la contraseña después de instalar
INSERT INTO admins (nombre, usuario, contrasena) VALUES (
    'Administrador GISSAP',
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);