-- Esquema de base de datos para ConviveSeguro (InfinityFree / phpMyAdmin)

CREATE TABLE IF NOT EXISTS encuesta_bullying (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_participante VARCHAR(100) DEFAULT NULL,
    correo_contacto VARCHAR(120) DEFAULT NULL,
    edad TINYINT UNSIGNED DEFAULT NULL,
    sexo VARCHAR(30) NOT NULL DEFAULT 'Prefiero no decirlo',
    sabe_bullying VARCHAR(50) NOT NULL,
    escuchado_bullying VARCHAR(50) NOT NULL,
    es_problema VARCHAR(50) NOT NULL,
    tipos_bullying VARCHAR(255) NOT NULL,
    frecuencia VARCHAR(50) NOT NULL,
    apodos_bullying VARCHAR(80) NOT NULL,
    afecta_rendimiento VARCHAR(50) NOT NULL,
    causa_emocionales VARCHAR(80) NOT NULL,
    ha_presenciado VARCHAR(50) NOT NULL,
    sabe_que_hacer VARCHAR(50) NOT NULL,
    a_quien_acudir VARCHAR(80) NOT NULL,
    maestros_actuan VARCHAR(50) NOT NULL,
    victimas_apoyo VARCHAR(50) NOT NULL,
    redes_aumentan VARCHAR(50) NOT NULL,
    visto_ciberbullying VARCHAR(80) NOT NULL,
    orientacion_psicologica VARCHAR(50) NOT NULL,
    sanciones_ayudan VARCHAR(50) NOT NULL,
    mas_campanas VARCHAR(50) NOT NULL,
    participaria VARCHAR(50) NOT NULL,
    propuesta TEXT,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_encuesta_fecha (fecha_registro),
    INDEX idx_encuesta_sexo (sexo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS puntuaciones_juego (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    puntuacion INT NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_juego_puntuacion (puntuacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS puntuaciones_camarun (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    modo VARCHAR(30) NOT NULL DEFAULT 'Modo Toño',
    puntuacion INT NOT NULL,
    rango VARCHAR(40) NOT NULL DEFAULT 'Combi de Bronce',
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_camarun_puntuacion (puntuacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    nombre_completo VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol VARCHAR(30) NOT NULL DEFAULT 'admin',
    ultimo_acceso DATETIME DEFAULT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
