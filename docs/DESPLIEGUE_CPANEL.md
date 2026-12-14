# Guía de Despliegue en Hosting cPanel

Plataforma **Lengua y Literatura 9no EGB** (PHP + MySQL, sin dependencias de Composer ni Node).

Esta guía lleva el proyecto desde el repositorio local hasta un hosting compartido con cPanel. Sigue los pasos en orden: los pasos 3 y 4 corrigen configuraciones que funcionan en local pero **fallan en cPanel**.

---

## 0. Antes de empezar

| Requisito | Detalle |
| :--- | :--- |
| PHP | 8.0 o superior, con `pdo_mysql` activo (cPanel → **Select PHP Version** / **MultiPHP Manager**). |
| MySQL / MariaDB | Cualquier versión que ofrezca el hosting (5.7+ / 10.3+). |
| Espacio en disco | Al menos **150 MB** (el libro `LENGUA_Y_LITERATURA_9.pdf` pesa ~109 MB). |
| Dominio | El sitio debe vivir en la **raíz** de un dominio o subdominio (ej. `https://lengua.midominio.com/`). |
| SSL | Certificado HTTPS activo (cPanel → **SSL/TLS Status** → AutoSSL). |

> **¿Por qué en la raíz y no en una subcarpeta?** El código usa rutas absolutas como `/api/auth/login.php` y `/dashboard/admin/`. Si lo subes a `midominio.com/lengua/`, el navegador buscará `midominio.com/api/...` y todo fallará. La solución más simple es crear un **subdominio** (cPanel → **Domains** → *Create A New Domain*) cuya carpeta raíz sea, por ejemplo, `public_html/lengua`.

---

## 1. Preparar el paquete en tu computadora

Sube **solo** lo que la aplicación necesita. No subas `.git`, documentación ni scripts de instalación.

**Incluir:**

```
index.html
login.html
.htaccess              (la versión corregida del paso 3)
LENGUA_Y_LITERATURA_9.pdf
api/
assets/
css/
dashboard/
js/
views/
```

**No incluir:**

```
.git/  .gitignore  docs/  contenidosmd/  pdf-forge-exports/
sql/                   (se importa por phpMyAdmin, no se sube)
README.md  implementation_plan.md  implementation_55plan.md
```

> El PDF del libro está en `.gitignore`, así que **no viene al clonar el repositorio**. Cópialo aparte desde tu máquina; sin él, la vista `views/libro.html` mostrará un error.

Comprime las carpetas y archivos de la lista "Incluir" en un `.zip` (ej. `lengua-deploy.zip`). Si el zip pesa demasiado para el Administrador de Archivos, sube el PDF por separado o usa FTP (FileZilla).

---

## 2. Crear la base de datos en cPanel

1. cPanel → **Manage My Databases** (o *MySQL® Databases*).
2. **Create New Database**: escribe `lengua`. cPanel le añadirá tu prefijo de cuenta → quedará como `cpusuario_lengua`. **Anota el nombre completo.**
3. **Add New User**: crea `app` con una contraseña fuerte (usa el generador). Quedará como `cpusuario_app`. **Anota usuario y contraseña.**
4. **Add User To Database**: asigna `cpusuario_app` a `cpusuario_lengua` y marca **ALL PRIVILEGES**.

### Importar las tablas y los datos

En cPanel **no puedes ejecutar `CREATE DATABASE`**, y los scripts traen el nombre de la base de datos de local. Antes de importarlos, edita una copia en tu computadora:

**`sql/schema.sql`**: borra o comenta las líneas 7–11:

```sql
-- CREATE DATABASE IF NOT EXISTS lengua_literatura_9no
--     CHARACTER SET utf8mb4
--     COLLATE utf8mb4_unicode_ci;
--
-- USE lengua_literatura_9no;
```

**`sql/seed.sql`**: borra o comenta la línea 6:

```sql
-- USE lengua_literatura_9no;
```

Luego:

1. cPanel → **phpMyAdmin**.
2. En el panel izquierdo, haz clic en `cpusuario_lengua`.
3. Pestaña **Importar** → selecciona `schema.sql` → **Importar**.
4. Repite con `seed.sql`.
5. Verifica que aparezcan 9 tablas: `activities`, `activity_files`, `audit_log`, `grades`, `notifications`, `quiz_templates`, `sessions`, `submissions`, `users`.

---

## 3. Corregir el `.htaccess` (obligatorio)

El `.htaccess` del repositorio contiene un bloque `<Directory "uploads">`. Apache **no permite `<Directory>` dentro de `.htaccess`**, y en cPanel eso produce **Error 500 en todo el sitio**. Además usa la sintaxis antigua `Order/Deny` de Apache 2.2.

Reemplaza el contenido del `.htaccess` de la raíz por:

```apache
# ===========================================================================
# Lengua y Literatura 9no EGB - Configuración para cPanel (Apache 2.4)
# ===========================================================================

# Forzar HTTPS
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Bloquear acceso directo a la configuración y a scripts SQL
    RewriteRule ^api/config/ - [F,L]
    RewriteRule ^sql/ - [F,L]
</IfModule>

# Proteger archivos sensibles
<FilesMatch "\.(sql|md|log|env|bak)$">
    Require all denied
</FilesMatch>

# No listar el contenido de carpetas
Options -Indexes

# Límites de subida (si el hosting los permite aquí; si no, ver paso 6)
<IfModule mod_php.c>
    php_value upload_max_filesize 10M
    php_value post_max_size 12M
</IfModule>
```

Y crea un archivo nuevo **`uploads/.htaccess`** (en la carpeta `uploads/`) para que nadie pueda ejecutar PHP subido por estudiantes:

```apache
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|phps|phar)$">
    Require all denied
</FilesMatch>
Options -Indexes -ExecCGI
```

---

## 4. Configurar la conexión a la base de datos

Edita **`api/config/database.php`** con los datos del paso 2:

```php
define('DB_HOST', 'localhost');              // En cPanel casi siempre es localhost
define('DB_PORT', '3306');
define('DB_NAME', 'cpusuario_lengua');       // Nombre completo, con prefijo
define('DB_USER', 'cpusuario_app');          // Usuario completo, con prefijo
define('DB_PASS', 'LA_CONTRASEÑA_GENERADA');
define('DB_CHARSET', 'utf8mb4');

define('APP_URL', 'https://lengua.midominio.com');  // Tu dominio real
```

> Haz este cambio **solo en el servidor** (o en la copia que subes). No hagas commit de la contraseña real al repositorio.

### Seguridad de sesión (ya incluida)

`api/config/session.php` ya trae, sin configurar nada: cookie de sesión `HttpOnly` + `SameSite=Lax` (y `Secure` cuando el sitio usa HTTPS), CORS limitado al propio dominio, cierre de sesión tras 2 horas de inactividad y bloqueo de 15 minutos tras 5 intentos fallidos de ingreso. Los valores se ajustan en las constantes al inicio de ese archivo (`SESSION_IDLE_TIMEOUT`, `LOGIN_MAX_ATTEMPTS`, `LOGIN_LOCKOUT_MINUTES`).

---

## 5. Subir los archivos

1. cPanel → **File Manager** → entra a la carpeta raíz del dominio/subdominio (ej. `public_html/lengua`).
2. **Upload** → sube `lengua-deploy.zip`.
3. Clic derecho sobre el zip → **Extract**. Comprueba que `index.html` quede directamente en la raíz (no dentro de una subcarpeta extra).
4. Borra el `.zip`.
5. Activa **Settings → Show Hidden Files (dotfiles)** para ver y editar el `.htaccess`.

### Carpeta de subidas

Las entregas de los estudiantes se guardan en `uploads/activities/`. Créala si no existe:

1. **+ Folder** → `uploads`
2. Dentro de `uploads`: **+ Folder** → `activities`
3. Clic derecho → **Change Permissions** → `755` en ambas carpetas.
4. Coloca dentro de `uploads/` el `.htaccess` del paso 3.

> Si al entregar una actividad aparece un error de escritura, prueba `775`. **Nunca uses `777`.**

---

## 6. Ajustes de PHP en cPanel

cPanel → **Select PHP Version** (CloudLinux) o **MultiPHP Manager** + **MultiPHP INI Editor**:

| Ajuste | Valor |
| :--- | :--- |
| Versión PHP | 8.1 o 8.2 |
| Extensiones | `pdo`, `pdo_mysql`, `mbstring`, `fileinfo` activadas |
| `upload_max_filesize` | `10M` (la app acepta hasta 10 MB) |
| `post_max_size` | `12M` |
| `display_errors` | `Off` (en producción) |

Si el hosting usa PHP-FPM, las líneas `php_value` del `.htaccess` se ignoran o dan error 500. En ese caso, **bórralas** del `.htaccess` y configura los límites aquí.

---

## 7. Cambiar las contraseñas de los usuarios de prueba

`sql/seed.sql` crea cuentas con contraseñas públicas (están escritas en el propio archivo y en el repositorio):

| Rol | Correo | Contraseña de prueba |
| :--- | :--- | :--- |
| Administrador | `admin@sanlorenzo.edu.ec` | `Admin2026!` |
| Docente | `maria.gonzalez@sanlorenzo.edu.ec` | `Docente2026!` |
| Estudiantes (5) | `carlos.ramirez@…`, `ana.morales@…`, etc. | `Est2026!` |

**En cuanto el sitio funcione:**

1. Entra como administrador y cambia su contraseña con **Cambiar contraseña** (al pie del menú lateral).
2. Elimina o desactiva a los estudiantes y docentes de ejemplo, y crea las cuentas reales.

Si el panel no permite cambiar la contraseña del propio admin, genera un hash en tu computadora:

```bash
php -r "echo password_hash('NuevaContraseñaSegura', PASSWORD_BCRYPT), PHP_EOL;"
```

y actualízalo en phpMyAdmin → tabla `users` → fila del admin → columna `password_hash`.

> Si prefieres empezar sin datos de ejemplo, importa solo `schema.sql` y crea el administrador a mano con un `INSERT` en phpMyAdmin usando el hash generado (`rol = 'admin'`, `activo = 1`).

---

## 8. Verificación final

Abre el sitio en el navegador y revisa cada punto:

- [ ] `https://lengua.midominio.com/` carga el portal con estilos (Bootstrap viene de CDN, requiere internet).
- [ ] `http://…` redirige automáticamente a `https://…`.
- [ ] `views/libro.html` abre el libro PDF.
- [ ] `login.html` → el administrador entra y llega a `/dashboard/admin/`.
- [ ] El docente entra y ve sus actividades; el estudiante también.
- [ ] Admin → **Paralelos** muestra los paralelos con sus estudiantes y docentes; un estudiante solo ve las actividades de su paralelo.
- [ ] Un estudiante sube un archivo a una actividad y el docente puede descargarlo.
- [ ] Las siguientes URLs devuelven **403 Prohibido**:
  - `https://lengua.midominio.com/api/config/database.php`
  - `https://lengua.midominio.com/README.md`
- [ ] `https://lengua.midominio.com/sql/setup.php` devuelve **403 o 404** (no debe existir en el servidor).

---

## 9. Solución de problemas

| Síntoma | Causa probable | Solución |
| :--- | :--- | :--- |
| **Error 500** en todo el sitio | `.htaccess` con `<Directory>` o `php_value` no soportado | Usa el `.htaccess` del paso 3; si persiste, quita el bloque `php_value`. Revisa cPanel → **Errors**. |
| Login responde *"Error de conexión a la base de datos"* | Datos de `database.php` incorrectos | Verifica nombre de BD y usuario **con prefijo**, y que el usuario tenga privilegios sobre la BD. |
| Login correcto pero vuelve a pedir sesión | Cookie `secure` sin HTTPS, o sesión no guardada | Activa SSL; si aún no hay SSL, pon temporalmente `'secure' => false`. |
| Peticiones a `/api/...` dan 404 | Sitio instalado en una subcarpeta | Usa un subdominio cuya raíz sea la carpeta del proyecto (ver paso 0). |
| Error al importar `schema.sql`: *access denied … CREATE DATABASE* | No se comentaron las líneas `CREATE DATABASE` / `USE` | Repite el paso 2 con los archivos editados. |
| El libro no carga | Falta `LENGUA_Y_LITERATURA_9.pdf` en la raíz | Súbelo por FTP; respeta mayúsculas y guiones bajos del nombre. |
| No se pueden subir archivos | Carpeta `uploads/activities` inexistente o sin permisos, o límite de PHP | Paso 5 (permisos) y paso 6 (`upload_max_filesize`). |
| Caracteres raros (Ã±, Ã©) | Importación sin UTF-8 | En phpMyAdmin, al importar, elige *Conjunto de caracteres: utf-8*. |

---

## 10. Actualizaciones futuras

1. Haz una copia de seguridad antes de actualizar: cPanel → **Backup** (descarga la base de datos y la carpeta del sitio).
2. Sube solo los archivos que cambiaron. **No sobrescribas** `api/config/database.php` ni `.htaccess` del servidor con las versiones locales: tienen los datos de tu hosting. (`api/config/session.php` sí se sube: ya no tiene nada propio del servidor.)
3. **Nunca** vuelvas a importar `seed.sql` en producción: empieza borrando usuarios, actividades, entregas y notas, así que **borra todos los datos reales**.
4. Si hay cambios en la estructura de la base de datos, aplícalos con el script de migración correspondiente (o sentencias `ALTER TABLE`) en phpMyAdmin, no reimportando `schema.sql`.

### 10.1 Actualización: paralelos

Esta versión agrega paralelos (9no A, 9no B…): cada estudiante pertenece a uno, un docente puede tener varios y cada actividad se asigna a uno o más. **La base de datos del hosting necesita un cambio antes de subir los archivos**, o el panel dará errores.

1. Copia de seguridad (paso 1 de esta sección).
2. cPanel → **phpMyAdmin** → selecciona la base de datos del sitio → pestaña **Importar** → elige `sql/migracion_paralelos.sql` (en el paquete: `sql-para-phpmyadmin/3_migracion_paralelos.sql`) → conjunto de caracteres *utf-8* → **Importar**.
   - Crea las tablas nuevas y el paralelo **9no A**, y le asigna todos los estudiantes, docentes y actividades que ya existían. Nadie deja de ver nada.
   - Se ejecuta **una sola vez**. Si la repites, phpMyAdmin muestra *Duplicate column name 'paralelo_id'* y no cambia nada más.
3. Sube los archivos actualizados (incluido `api/config/session.php`), sin tocar `database.php` ni `.htaccess`.
4. Entra como administrador → **Paralelos**: crea los demás paralelos y reparte estudiantes y docentes con los botones de cada tarjeta.
5. Comprueba con una cuenta de estudiante que ve sus actividades.

### 10.2 Actualización: años lectivos

Esta versión organiza todo por **año lectivo** (2026-2027, 2027-2028…). Al terminar el año, el administrador inicia el siguiente desde el panel y el anterior queda **archivado en solo lectura**, con sus paralelos, actividades, entregas y notas.

1. Haz una copia de seguridad.
2. Si aún no lo hiciste, ejecuta primero la migración de paralelos (sección 10.1).
3. En phpMyAdmin, importa **una sola vez** `sql/migracion_anios_lectivos.sql` (en el paquete: `sql-para-phpmyadmin/4_migracion_anios_lectivos.sql`). Crea el año **2026-2027 (Sierra-Amazonía)** y le asigna los paralelos y actividades existentes. Si la repites, se detiene con *Duplicate entry '2026-2027'* sin cambiar nada.
4. Sube los archivos actualizados.
5. Entra como administrador → **Años lectivos** y, si hace falta, corrige el nombre, el régimen (Sierra-Amazonía o Costa-Galápagos) y las fechas con **Editar datos**.

**Al terminar cada año:** cierra primero las notas, supletorios y recuperaciones. Luego, en **Años lectivos → Iniciar nuevo año**, elige los paralelos del año nuevo y decide si se mantienen los docentes, si se copian las actividades como borradores y si se desactivan las cuentas de los estudiantes que terminan. Después asigna los estudiantes en **Paralelos**. Haz una copia de seguridad antes: la operación no se puede deshacer desde el panel.
