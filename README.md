# 📘 ConviveSeguro — Prevención del Bullying Escolar
> **Materia:** Implementación de Aplicaciones Web  
> **Semana 14:** Documentación Técnica, Estructura y Proceso de Despliegue  
> **Escuela:** CBTis 49 | **Grupo:** 5sF

---

## 📌 1. Información General del Proyecto

* **Nombre del Proyecto:** ConviveSeguro (Prevención del Bullying Escolar)
* **Institución:** CBTis 49
* **Equipo de Desarrollo / Autores:**
  * **Andrés Alejandro Zaldaña Arambula** — Rol: Desarrollador principal
  * **Fernando Martinez Godinez** — Rol: Desarrollador del apartado visual
  * **Luis Kalani Cervantes** — Rol: Desarrollador ayudante de backend
* **Grupo y Turno:** 5° Semestre — Grupo 5sF
* **Profesor(a):** Dunia Luna Martínez
* **Enlace al Repositorio en GitHub:** https://github.com/Andres2709-git/mi_proyecto_web
* **Enlace al Sitio Web Publicado:** `[Insertar enlace de tu sitio en InfinityFree]`

---

## 🎯 2. Descripción General y Propósito del Sitio

### 2.1 ¿Qué es este sitio web?
**ConviveSeguro** es una plataforma web escolar creada para informar a los estudiantes sobre el bullying, cómo identificar sus diferentes tipos y qué hacer cuando alguien lo vive o lo presencia. Además de la guía informativa, incluye una encuesta anónima de 20 preguntas conectada a MySQL, una página pública de resultados con gráficas automáticas y un panel administrativo para revisar, filtrar, editar o exportar los registros. Como extra interactivo, incorpora dos minijuegos escondidos (*easter eggs*) que guardan su tabla de puntuaciones en la misma base de datos.

### 2.2 Problema que resuelve
* Ofrece a los estudiantes un canal digital seguro, confidencial y rápido para responder sobre el bullying en su escuela y dejar propuestas de mejora.
* Centraliza recursos informativos útiles (tipos de acoso, señales de alerta y red de apoyo) junto con gráficas reales sobre cómo perciben el problema los alumnos.

### 2.3 Público Objetivo
1. **Estudiantes de preparatoria (15 a 18 años):** Para informarse, contestar la encuesta anónima y consultar los resultados.
2. **Docentes, tutores y orientadores:** Para ver estadísticas actualizadas, revisar las propuestas desde el panel de administración y exportarlas en CSV.

---

## 💻 3. Requisitos del Sistema y Stack Tecnológico

| Capa / Herramienta | Tecnología / Programa | Versión Recomendada | Función en el Proyecto |
| :--- | :--- | :--- | :--- |
| **Frontend** | HTML5, CSS3, JavaScript | Actual | Estructura, diseño responsivo, carrusel, animaciones y validación en navegador |
| **Gráficas** | Chart.js (CDN) | 4.4.4 | Gráficas de barras y pastel en la sección de resultados (`datos.php`) |
| **Backend** | PHP (PDO) | 8.x | Procesamiento de encuestas, sesiones, panel CRUD y endpoints de minijuegos |
| **Base de Datos** | MySQL / MariaDB | 8.0 / 10.x | Almacenamiento de encuestas, cuentas admin y rankings de minijuegos |
| **Servidor Local** | XAMPP (Apache + MySQL) | 8.2+ | Entorno de pruebas en computadora antes de subir al hosting |
| **Hosting Remoto** | InfinityFree | Gratuito | Publicación del sitio en producción dentro de `htdocs` |
| **Gestión BD Remota** | phpMyAdmin | Incluido | Importación de `setup_database.sql` y verificación de tablas |
| **Transferencia FTP** | FileZilla | Última estable | Subida de carpetas y archivos al servidor remoto |
| **Control de Versiones** | Git y GitHub | 2.x | Respaldo y control de cambios del proyecto |
| **Editor de Código** | Visual Studio Code | Última estable | Edición y organización de todos los archivos |

---

## 📂 4. Estructura de Directorios del Proyecto

```text
ConviveSeguro/
├── css/
│   └── estilos.css            # Estilos visuales, diseño responsivo y animaciones
├── js/
│   └── animaciones.js         # Barra de lectura, contadores animados y efectos suaves
├── img/                       # Recursos gráficos optimizados en WebP (< 200 KB)
│   ├── hero-convivencia.webp
│   ├── ciberbullying.webp
│   ├── red-apoyo.webp
│   └── comunidad-segura.webp
├── index.php                  # Página de inicio con métricas en vivo, guía, galería y carrusel
├── contacto.php               # Encuesta anónima de 20 preguntas con barra de progreso
├── datos.php                  # Resultados públicos con 10 gráficas (XLSX + MySQL) y tabla
├── login.php                  # Acceso administrativo con protección contra fuerza bruta
├── dashboard.php              # Panel CRUD para buscar, editar, eliminar y exportar CSV
├── juego.php                  # Easter egg 1: minijuego Plataformas 67 con Top 10 en MySQL
├── camarun.php                # Easter egg 2: minijuego retro CamaRUN con Top 10 en MySQL
├── navbar.php                 # Barra de navegación compartida (escritorio y móvil)
├── footer.php                 # Pie de página compartido
├── db.php                     # Conexión PDO segura a la base de datos MySQL
├── security.php               # Cabeceras HTTP, sesiones, CSRF, escape XSS y login seguro
├── survey_config.php          # Configuración de preguntas, validación PHP y lector de XLSX
├── setup_database.sql         # Script de creación de tablas e índices para phpMyAdmin
└── README.md                  # Documentación técnica oficial del proyecto
```

### Descripción de Archivos Clave:
* **`index.php`**: Portada principal con métricas consultadas en vivo, guía sobre qué es el bullying, galería visual, carrusel infinito de tipos de bullying y protocolo de acción.
* **`db.php`**: Establece la conexión segura con MySQL mediante PDO utilizando las credenciales del servidor de InfinityFree en producción.
* **`contacto.php`**: Formulario de encuesta anónima con validaciones HTML5 en cliente y verificación en servidor mediante `survey_config.php`.
* **`datos.php`**: Combina las respuestas de `datos.xlsx` (si existe) con los registros guardados en MySQL y genera 10 gráficas interactivas.
* **`login.php` y `dashboard.php`**: Acceso protegido y panel privado para administrar encuestas, puntajes de los minijuegos, usuarios administradores y exportación en CSV.
* **`setup_database.sql`**: Script SQL (`InnoDB` / `utf8mb4_unicode_ci`) que crea las 4 tablas del sistema con sus llaves primarias, `AUTO_INCREMENT` e índices.

---

## 🛠️ 5. Guía de Instalación y Configuración Local (XAMPP)

1. **Clonar Repositorio:**
   ```bash
   cd C:/xampp/htdocs/
   git clone https://github.com/Andres2709-git/mi_proyecto_web.git ConviveSeguro
   ```
2. **Iniciar Servidores en XAMPP Control Panel:** Iniciar **Apache** y **MySQL**.
3. **Importar Base de Datos:**
   * Entrar a `http://localhost/phpmyadmin`.
   * Crear la base de datos local `conviveseguro` (cotejamiento `utf8mb4_unicode_ci`).
   * Ir a **Importar** y ejecutar `setup_database.sql`.
4. **Verificar `db.php` Local:**
   ```php
   $host     = 'localhost';
   $dbname   = 'conviveseguro';
   $user     = 'root';
   $password = '';
   ```
5. **Prueba en Navegador:** Abrir `http://localhost/ConviveSeguro/index.php`.

---

## 🚀 6. Guía de Despliegue en Producción (InfinityFree + FileZilla)

1. **Crear Base de Datos Remota:** En InfinityFree -> **MySQL Databases** -> Crear la base de datos `if0_43253751_Prevencionbullying` -> Abrir **phpMyAdmin** -> Importar y ejecutar `setup_database.sql` verificando que existan las 4 tablas con `AUTO_INCREMENT` activo.
2. **Actualizar `db.php` para Producción:**
   ```php
   $host     = getenv('DB_HOST') ?: 'sql210.infinityfree.com';
   $dbname   = getenv('DB_NAME') ?: 'if0_43253751_Prevencionbullying';
   $user     = getenv('DB_USER') ?: 'if0_43253751';
   $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'CLAVE_ASIGNADA';
   ```
3. **Subir por FTP en FileZilla:**
   * Conectar con Servidor FTP (`ftpupload.net`), Usuario (`if0_43253751`), Contraseña asignada y Puerto `21`.
   * Transferir todos los archivos y carpetas (`css/`, `js/`, `img/`, archivos `.php` y `setup_database.sql`) dentro de la carpeta pública **`htdocs`**.
   * Confirmar que el archivo inicial sea `index.php` en minúsculas.

---

## 🛡️ 7. Arquitectura de Datos y Seguridad Web

### 7.1 Esquema de la Base de Datos (`setup_database.sql`)

Todas las tablas utilizan el motor **`InnoDB`** y cotejamiento **`utf8mb4_unicode_ci`**.

#### Esquema de la Tabla `encuesta_bullying`
| Campo | Tipo | Llave | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | Primary Key (`AUTO_INCREMENT`) | Identificador único de cada encuesta |
| `nombre_participante` | `VARCHAR(100)` | DEFAULT `NULL` | Nombre opcional del participante |
| `correo_contacto` | `VARCHAR(120)` | DEFAULT `NULL` | Correo electrónico opcional del participante |
| `edad` | `TINYINT UNSIGNED` | DEFAULT `NULL` | Edad opcional del estudiante |
| `sexo` | `VARCHAR(30)` | NOT NULL / INDEX (`idx_encuesta_sexo`) | Sexo del participante (por defecto `'Prefiero no decirlo'`) |
| `sabe_bullying` | `VARCHAR(50)` | NOT NULL | Indica si el alumno sabe qué es el bullying |
| `escuchado_bullying` | `VARCHAR(50)` | NOT NULL | Indica si ha escuchado casos de bullying |
| `es_problema` | `VARCHAR(50)` | NOT NULL | Percepción sobre si el bullying es un problema escolar |
| `tipos_bullying` | `VARCHAR(255)` | NOT NULL | Tipos de bullying identificados por el estudiante |
| `frecuencia` | `VARCHAR(50)` | NOT NULL | Frecuencia percibida con la que ocurre el acoso |
| `apodos_bullying` | `VARCHAR(80)` | NOT NULL | Opinión sobre si poner apodos se considera bullying |
| `afecta_rendimiento` | `VARCHAR(50)` | NOT NULL | Percepción de si el acoso afecta el rendimiento escolar |
| `causa_emocionales` | `VARCHAR(80)` | NOT NULL | Opinión sobre si provoca afectaciones emocionales |
| `ha_presenciado` | `VARCHAR(50)` | NOT NULL | Indica si ha presenciado alguna situación de bullying |
| `sabe_que_hacer` | `VARCHAR(50)` | NOT NULL | Indica si sabe cómo actuar ante un caso de bullying |
| `a_quien_acudir` | `VARCHAR(80)` | NOT NULL | Persona o instancia escolar a la que acudiría por apoyo |
| `maestros_actuan` | `VARCHAR(50)` | NOT NULL | Percepción sobre si los docentes actúan ante el problema |
| `victimas_apoyo` | `VARCHAR(50)` | NOT NULL | Opinión sobre si las víctimas reciben apoyo suficiente |
| `redes_aumentan` | `VARCHAR(50)` | NOT NULL | Percepción de si las redes sociales incrementan el acoso |
| `visto_ciberbullying` | `VARCHAR(80)` | NOT NULL | Indica si ha presenciado situaciones de ciberbullying |
| `orientacion_psicologica` | `VARCHAR(50)` | NOT NULL | Opinión sobre la importancia de la orientación psicológica |
| `sanciones_ayudan` | `VARCHAR(50)` | NOT NULL | Opinión sobre si las sanciones ayudan a frenar el bullying |
| `mas_campanas` | `VARCHAR(50)` | NOT NULL | Opinión sobre la necesidad de más campañas preventivas |
| `participaria` | `VARCHAR(50)` | NOT NULL | Disposición a participar en actividades de prevención |
| `propuesta` | `TEXT` | NULL | Propuesta abierta de mejora redactada por el alumno |
| `fecha_registro` | `DATETIME` | DEFAULT `CURRENT_TIMESTAMP` / INDEX (`idx_encuesta_fecha`) | Fecha y hora de registro automático |

#### Esquema de la Tabla `puntuaciones_juego`
| Campo | Tipo | Llave | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | Primary Key (`AUTO_INCREMENT`) | Identificador único del puntaje |
| `nombre` | `VARCHAR(50)` | NOT NULL | Nombre o alias del jugador en Plataformas 67 |
| `puntuacion` | `INT` | NOT NULL / INDEX (`idx_juego_puntuacion`) | Puntuación obtenida para el ranking Top 10 |
| `fecha` | `DATETIME` | DEFAULT `CURRENT_TIMESTAMP` | Fecha y hora de registro automático |

#### Esquema de la Tabla `puntuaciones_camarun`
| Campo | Tipo | Llave | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | Primary Key (`AUTO_INCREMENT`) | Identificador único del puntaje |
| `nombre` | `VARCHAR(50)` | NOT NULL | Nombre o alias del jugador en CamaRUN |
| `modo` | `VARCHAR(30)` | NOT NULL / DEFAULT `'Modo Toño'` | Modo de juego seleccionado |
| `puntuacion` | `INT` | NOT NULL / INDEX (`idx_camarun_puntuacion`) | Puntuación alcanzada en la partida |
| `rango` | `VARCHAR(40)` | NOT NULL / DEFAULT `'Combi de Bronce'` | Rango o premio obtenido al finalizar |
| `fecha` | `DATETIME` | DEFAULT `CURRENT_TIMESTAMP` | Fecha y hora de registro automático |

#### Esquema de la Tabla `admins`
| Campo | Tipo | Llave | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | Primary Key (`AUTO_INCREMENT`) | Identificador único del administrador |
| `username` | `VARCHAR(80)` | UNIQUE / NOT NULL | Nombre de usuario único para iniciar sesión |
| `nombre_completo` | `VARCHAR(120)` | NOT NULL | Nombre completo del administrador |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Contraseña cifrada con `password_hash()` |
| `rol` | `VARCHAR(30)` | NOT NULL / DEFAULT `'admin'` | Nivel de permisos dentro del panel administrativo |
| `ultimo_acceso` | `DATETIME` | DEFAULT `NULL` | Fecha y hora del último inicio de sesión |
| `fecha_creacion` | `DATETIME` | DEFAULT `CURRENT_TIMESTAMP` | Fecha y hora automática de alta de la cuenta |

### 7.2 Medidas de Seguridad
1. **Consultas Preparadas PDO:** Todas las sentencias SQL utilizan `prepare()` y `execute()` con `PDO::ATTR_EMULATE_PREPARES => false` para evitar la inyección SQL (SQLi).
2. **Sanitización XSS y Contraseñas Cifradas:** Toda salida de texto en pantalla se sanitiza con `e()` (`htmlspecialchars()` en UTF-8) y las claves de `admins` se almacenan con `password_hash()` y se verifican con `password_verify()`.
3. **Validación Doble Capa:** Validación HTML5 en navegador (`required`, `type="email"`, `type="number"`, `min`/`max`, `maxlength`) reforzada en servidor dentro de `survey_config.php` y `security.php` con `filter_var()`, `filter_input()`, `preg_match()` y listas blancas.
4. **Protección de Sesiones y Formularios:** Tokens CSRF en peticiones POST, cabeceras HTTP de seguridad (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`), cookies `HttpOnly` + `SameSite=Lax`, cierre por inactividad (30 min) y bloqueo temporal tras 5 intentos fallidos de acceso.

---

## 📊 8. Control de Calidad: Pruebas y Rendimiento

* **Pruebas Funcionales:** Verificación de envíos correctos en `contacto.php`, bloqueo de campos vacíos o inválidos, persistencia inmediata en `datos.php` y `dashboard.php`, rutas relativas en minúsculas sin errores 404 y diseño responsivo en celular y escritorio.
* **Auditoría Lighthouse:** Objetivo de rendimiento $\ge 85$, carga $< 3$ segundos y las 4 imágenes de `img/` optimizadas en formato **WebP** ($< 200$ KB) con `loading="lazy"` para cuidar los límites de InfinityFree.

---

## 🔄 9. Flujo de Trabajo con Git y GitHub

```bash
git status
git add .
git commit -m "Semana 14: Finaliza documentación técnica README.md"
git push origin main
```

---

## 📝 10. Conclusiones

Con **ConviveSeguro** se consolidó una documentación técnica estructurada que respalda la trazabilidad, la seguridad web, la optimización de recursos y el despliegue completo del proyecto escolar del **CBTis 49 (5sF)** en InfinityFree.