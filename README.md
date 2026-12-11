# ConviveSeguro - Prevención del Bullying Escolar

> **Materia:** Implementación de Aplicaciones Web  
> **Escuela:** CBTis 49  
> **Grupo:** 5sF  

---

## 1. Información General del Proyecto

* **Nombre del Proyecto:** ConviveSeguro (Prevención del Bullying Escolar)
* **Institución:** CBTis 49
* **Equipo de Desarrollo:**
  * **Andrés Alejandro Zaldaña Arambula** — Desarrollador principal
  * **Fernando Martinez Godinez** — Desarrollador del apartado visual
  * **Luis Kalani Cervantes** — Desarrollador ayudante de backend
* **Grupo:** 5sF
* **Docente:** [COMPLETAR AQUÍ]
* **Repositorio en GitHub:** [PONER AQUÍ EL LINK DE TU REPO]
* **Sitio Web Publicado (InfinityFree):** [PONER AQUÍ EL LINK DEL SITIO]

---

## 2. Descripción y Propósito del Sitio

### 2.1 ¿Qué es ConviveSeguro?
**ConviveSeguro** es un sitio web escolar creado para informar a los estudiantes sobre el bullying, cómo identificar sus diferentes tipos y qué hacer cuando alguien lo vive o lo presencia. Además de la guía informativa, incluye una encuesta anónima de 20 preguntas conectada a MySQL, una página pública de resultados con gráficas automáticas y un panel administrativo para revisar, filtrar, editar o exportar los registros. Como extra para hacerlo más entretenido, también metimos dos minijuegos escondidos (easter eggs) que guardan su tabla de puntuaciones en la misma base de datos.

### 2.2 Problema que busca resolver
* Dar a los estudiantes un medio confidencial y rápido para responder sobre el bullying en su escuela y dejar propuestas de mejora.
* Juntar en una misma página información útil (tipos de acoso, señales de alerta y red de apoyo) con gráficas reales de cómo ven el problema los alumnos.

### 2.3 Público Objetivo
1. **Estudiantes de preparatoria (15 a 18 años):** Para informarse, contestar la encuesta anónima y consultar los resultados.
2. **Docentes, tutores y orientadores:** Para ver estadísticas actualizadas, leer las propuestas desde el panel de administración y exportarlas en CSV.

---

## 3. Requisitos del Sistema y Tecnologías Usadas

| Capa / Herramienta | Tecnología / Programa | Versión | Función en el Proyecto |
| :--- | :--- | :--- | :--- |
| **Frontend** | HTML5, CSS3, JavaScript | Actual | Estructura, diseño responsivo, carrusel, animaciones y validación en navegador |
| **Gráficas** | Chart.js (CDN) | 4.4.4 | Gráficas de barras y pastel en la sección de resultados (`datos.php`) |
| **Backend** | PHP (PDO) | 8.x | Procesamiento de encuestas, sesiones, panel CRUD y endpoints de juegos |
| **Base de Datos** | MySQL / MariaDB | 8.0 / 10.x | Almacenamiento de encuestas, cuentas admin y rankings de minijuegos |
| **Servidor Local** | XAMPP (Apache + MySQL) | 8.2+ | Entorno de pruebas en computadora antes de subir al hosting |
| **Hosting Remoto** | InfinityFree | Gratuito | Publicación del sitio en producción dentro de `htdocs` |
| **Gestión de BD** | phpMyAdmin | Incluido | Importación de `setup_database.sql` y verificación de tablas |
| **Transferencia FTP** | FileZilla | Última estable | Subida de carpetas y archivos al servidor remoto |
| **Control de Versiones** | Git y GitHub | 2.x | Respaldo y control de cambios del proyecto |
| **Editor de Código** | Visual Studio Code | Última estable | Edición y organización de todos los archivos |

---

## 4. Estructura de Carpetas y Archivos

```text
ConviveSeguro/
├── css/
│   └── estilos.css            # Estilos del sitio, diseño responsivo y animaciones
├── js/
│   └── animaciones.js         # Barra de lectura, contadores animados y efectos suaves
├── img/                       # Ilustraciones optimizadas en formato WebP (< 200 KB)
│   ├── hero-convivencia.webp
│   ├── ciberbullying.webp
│   ├── red-apoyo.webp
│   └── comunidad-segura.webp
├── index.php                  # Página principal con métricas en vivo, guía, galería y carrusel
├── contacto.php               # Encuesta anónima de 20 preguntas con barra de progreso
├── datos.php                  # Resultados públicos con 10 gráficas (XLSX + MySQL) y tabla
├── login.php                  # Acceso administrativo con protección contra fuerza bruta
├── dashboard.php              # Panel para ver, buscar, editar, eliminar y exportar CSV
├── juego.php                  # Easter egg 1: minijuego Plataformas 67 con Top 10 en MySQL
├── camarun.php                # Easter egg 2: minijuego retro CamaRUN con Top 10 en MySQL
├── navbar.php                 # Barra de navegación compartida (escritorio y móvil)
├── footer.php                 # Pie de página compartido
├── db.php                     # Conexión PDO a la base de datos MySQL
├── security.php               # Cabeceras HTTP, sesiones, CSRF, escape XSS y login seguro
├── survey_config.php          # Configuración de preguntas, validación PHP y lector de XLSX
├── setup_database.sql         # Script SQL para crear tablas e índices en phpMyAdmin
└── README.md                  # Documentación técnica del proyecto
```

### Archivos principales:
* **`index.php`**: Portada con métricas consultadas en vivo, guía sobre qué es el bullying, galería visual, carrusel infinito de tipos de bullying y protocolo de acción.
* **`db.php`**: Conecta con el servidor MySQL de InfinityFree usando PDO y sin dejar datos de `localhost` ni `root` en producción.
* **`contacto.php`**: Formulario de la encuesta con validaciones HTML5 en el navegador y verificación en servidor mediante `survey_config.php`.
* **`datos.php`**: Combina respuestas de `datos.xlsx` (si existe) con los registros guardados en MySQL y genera 10 gráficas interactivas.
* **`dashboard.php` y `login.php`**: Área privada para administrar encuestas, puntajes de los juegos, usuarios administradores y descargas CSV.
* **`setup_database.sql`**: Crea las 4 tablas del sistema con sus llaves primarias, `AUTO_INCREMENT` e índices.

---

## 5. Instalación y Pruebas en Local (XAMPP)

1. **Clonar el proyecto dentro de `htdocs`:**
   ```bash
   cd C:/xampp/htdocs/
   git clone [PONER AQUÍ EL LINK DE TU REPO] ConviveSeguro
   ```
2. **Encender servicios en XAMPP:** Inicia **Apache** y **MySQL**.
3. **Importar la base de datos:**
   * Abre `http://localhost/phpmyadmin`.
   * Crea una base de datos llamada `conviveseguro` (cotejamiento `utf8mb4_unicode_ci`).
   * Entra a la pestaña **Importar**, selecciona `setup_database.sql` y ejecútalo.
4. **Configurar `db.php` solo para pruebas locales:**
   ```php
   $host     = 'localhost';
   $dbname   = 'conviveseguro';
   $user     = 'root';
   $password = '';
   ```
5. **Abrir en el navegador:** `http://localhost/ConviveSeguro/index.php`.

---

## 6. Despliegue en Producción (InfinityFree + FileZilla)

1. **Crear e importar la base de datos remota:**
   * En el panel de **InfinityFree**, entrar a **MySQL Databases** y crear la base de datos.
   * Abrir **phpMyAdmin**, seleccionar la base de datos e importar `setup_database.sql`.
   * Confirmar que existen las tablas `encuesta_bullying`, `puntuaciones_juego`, `puntuaciones_camarun` y `admins` con `AUTO_INCREMENT` activo.
2. **Credenciales remotas en `db.php`:**
   Se utilizan únicamente los datos reales del servidor MySQL de InfinityFree mediante PDO (sin `localhost` ni `root`):
   ```php
   $host     = getenv('DB_HOST') ?: 'sqlXXX.infinityfree.com';
   $dbname   = getenv('DB_NAME') ?: 'if0_XXXXXXXX_nombrebd';
   $user     = getenv('DB_USER') ?: 'if0_XXXXXXXX';
   $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'CLAVE_DEL_HOSTING';
   ```
3. **Subida por FTP con FileZilla:**
   * Conectar a `ftpupload.net` (puerto `21`) con el usuario y contraseña de la cuenta.
   * Subir todos los archivos y carpetas (`css/`, `js/`, `img/`, archivos `.php` y `setup_database.sql`) dentro de la carpeta **`htdocs/`**.
   * Verificar que el archivo de entrada se llame exactamente `index.php` en minúsculas.

---

## 7. Base de Datos y Seguridad Web

### 7.1 Esquema de Tablas (`setup_database.sql`)

| Tabla | Llave Primaria | Descripción |
| :--- | :--- | :--- |
| `encuesta_bullying` | `id` (`INT AUTO_INCREMENT`) | Guarda las 20 respuestas de la encuesta, datos opcionales (nombre, correo, edad), sexo y fecha de registro |
| `admins` | `id` (`INT AUTO_INCREMENT`) | Usuarios del dashboard con `username` único, `password_hash`, rol y último acceso |
| `puntuaciones_juego` | `id` (`INT AUTO_INCREMENT`) | Ranking de puntajes del minijuego Plataformas 67 |
| `puntuaciones_camarun` | `id` (`INT AUTO_INCREMENT`) | Ranking, modo jugado y premio obtenido en CamaRUN |

### 7.2 Medidas de Seguridad Implementadas
1. **Validación Doble Capa (HTML5 + PHP):** El formulario usa `required`, `type="email"`, `type="number"`, `min`/`max` y `maxlength` en el navegador. En el servidor, `survey_config.php` y `security.php` vuelven a validar cada campo con `filter_var()`, `filter_input()`, `preg_match()` y listas blancas de respuestas válidas.
2. **Prevención de Inyección SQL (SQLi):** Todas las consultas con datos del usuario se hacen con **Prepared Statements de PDO** (`prepare()` y `execute()`) y `PDO::ATTR_EMULATE_PREPARES => false`. No se concatenan variables en las sentencias SQL.
3. **Sanitización XSS y Contraseñas Cifradas:** Todo lo que se imprime en pantalla pasa por la función `e()` (`htmlspecialchars` en UTF-8). Las contraseñas de administradores se cifran con `password_hash()` y se verifican con `password_verify()`.
4. **Protección extra:** Tokens **CSRF** en formularios POST y guardado de puntajes, cabeceras de seguridad (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`), cookies de sesión `HttpOnly` + `SameSite=Lax`, cierre de sesión por inactividad (30 min) y bloqueo temporal tras 5 intentos fallidos de login.

---

## 8. Calidad, Rendimiento y Pruebas

* **Funcionamiento y navegación:** Todas las rutas internas están en minúsculas y apuntan de forma relativa dentro de `htdocs` (0 errores 404). El formulario muestra mensajes claros de éxito o error y el sitio se adapta a celular y escritorio.
* **Imágenes y recursos ligeros:** Las 4 ilustraciones en `img/` están comprimidas en formato **WebP** (todas por debajo de **200 KB**) con carga diferida (`loading="lazy"`) para cuidar la velocidad en **Google Lighthouse** (objetivo ≥ 80 y carga menor a 3s) y respetar los límites de CPU y hits de InfinityFree.
* **Persistencia verificada:** Los envíos desde `contacto.php` y los récords de los minijuegos se guardan en las tablas remotas de phpMyAdmin y se reflejan de inmediato en `datos.php` y `dashboard.php`.

---

## 9. Flujo de Trabajo con Git y GitHub

```bash
git status
git add .
git commit -m "Entrega final: imágenes WebP, animaciones y README"
git push origin main
```

---

## 10. Conclusión

Con **ConviveSeguro** logramos armar una página completa para el proyecto del **CBTis 49 (5sF)**, combinando diseño responsivo, imágenes optimizadas, base de datos funcional en InfinityFree y las medidas de seguridad vistas en clase.
