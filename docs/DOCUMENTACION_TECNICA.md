# ⚙️ Documentación Técnica del Sistema: Lengua y Literatura 9.º EGB

Este documento constituye el manual de referencia técnica, desarrollo y mantenimiento de la plataforma interactiva y de gestión académica de **Lengua y Literatura para 9.º Grado de Educación General Básica Superior** de la **Unidad Educativa Fiscomisional San Lorenzo**.

---

## 1. Requerimientos del Sistema y Compatibilidad

La plataforma ha sido desarrollada bajo una arquitectura **Full-Stack desacoplada**:
- **Frontend:** HTML5 semántico, Vanilla CSS3 estructurado en tokens, JavaScript modular (ES6+) y Bootstrap 5.3.3.
- **Backend:** PHP 8.0+ con arquitectura REST, codificación estricta en JSON, autenticación mediante sesiones de servidor seguras (cookies HttpOnly/SameSite/Secure en HTTPS) y PDO para MySQL.
- **Base de Datos:** MySQL 5.7+ o MariaDB 10.3+ con soporte de tipos JSON nativos y llaves foráneas en cascada.

### Compatibilidad de Navegadores
| Navegador | Versión Mínima Soportada | Estado de Compatibilidad |
| :--- | :--- | :--- |
| **Google Chrome / Chromium** | 90+ | Totalmente Compatible (Soporte CSS Grid, Flexbox, Custom Properties, Fetch API) |
| **Mozilla Firefox** | 88+ | Totalmente Compatible |
| **Microsoft Edge** | 90+ | Totalmente Compatible |
| **Apple Safari (macOS / iOS)** | 14.1+ | Totalmente Compatible |
| **Opera** | 76+ | Totalmente Compatible |
| **Navegadores Móviles (Android / iOS)** | Cualquier versión moderna | Optimizado con diseño táctil y responsive |

---

## 2. Dependencias Externas y Recursos CDN

1. **Bootstrap 5.3.3**
   - CSS: `https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css`
   - JS Bundle: `https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js`
   - *Uso:* Rejilla responsiva, modales accesibles y utilidades de espaciado.
2. **SheetJS (`xlsx@0.18.5`)**
   - `https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js`
   - *Uso:* Generar la plantilla y leer el Excel de importación de estudiantes (`dashboard/admin/usuarios.html`) y exportar reportes (`dashboard/docente/reportes.html`). El archivo se procesa en el navegador; al servidor solo llega JSON.
3. **Google Fonts**
   - Tipografías: `Outfit` (interfaz y lectura) y `Playfair Display` (títulos).
4. **PDF.js** en `views/libro.html` para el lector del libro digital.

---

## 3. Catálogo y Especificación de la API REST (`/api/`)

Convenciones generales:
- Todas las respuestas son `application/json` con la forma `{ "success": true|false, ... , "error"?: "mensaje" }`. Excepciones: `grades/export.php` y `grades/download_file.php` devuelven archivos.
- Las operaciones que modifican datos usan `POST` con cuerpo JSON (algunas aceptan también `PUT`/`DELETE`, pero el cliente usa siempre `POST` para funcionar en hostings que bloquean esos métodos).
- Códigos de error: `400` datos inválidos, `401` sin sesión, `403` rol o recurso no permitido, `404` no encontrado, `405` método no permitido, `409` conflicto (año lectivo archivado en solo lectura, nombre duplicado o sin año activo), `429` cuenta bloqueada por intentos fallidos.
- Los listados que dependen del año aceptan `?anio_lectivo_id=N` (por defecto, el año activo) y devuelven `anio_lectivo` y `editable`.

### 3.1 Autenticación (`/api/auth/`)

| Endpoint | Método | Roles | Parámetros | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `login.php` | `POST` | Público | `{ email, password }` | Verifica con `password_verify()`, aplica el bloqueo tras 5 intentos fallidos (15 min), regenera el ID de sesión y devuelve el usuario y su rol. |
| `check.php` | `GET` | Cualquiera | — | Estado de la sesión, datos del usuario, su paralelo (estudiante) o paralelos (docente) y el año lectivo activo. |
| `logout.php` | `POST` | Autenticado | — | Destruye la sesión y su cookie. |
| `change_password.php` | `POST` | Autenticado | `{ current_password, new_password }` | Cambia la contraseña propia (mínimo 6 caracteres). Las demás sesiones de esa cuenta dejan de ser válidas. |

### 3.2 Actividades y Quizzes (`/api/activities/`)

| Endpoint | Método | Roles | Parámetros | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `list.php` | `GET` | Todos | `?anio_lectivo_id` | **Admin:** todas las actividades del año. **Docente:** las suyas. **Estudiante:** las activas de su paralelo, con su entrega y nota. |
| `create.php` | `POST` | `docente` | `{ titulo, descripcion, tipo, fecha_inicio?, fecha_limite, nota_maxima, activa, paralelos[], preguntas? }` | Crea la actividad en el año activo, la asigna a los paralelos indicados (deben ser del docente), guarda el quiz en `quiz_templates` y, si está activa, notifica a los estudiantes de esos paralelos. `fecha_inicio` por defecto es ahora. |
| `update.php` | `POST` | `docente`, `admin` | `{ id, titulo?, descripcion?, tipo?, nota_maxima?, fecha_limite?, activa?, paralelos?, preguntas? }` | Actualiza la actividad, sus paralelos y su plantilla. `409` si el año está archivado. |
| `delete.php` | `POST` | `docente`, `admin` | `{ id }` | Elimina la actividad y, en cascada, sus entregas y notas. `409` si el año está archivado. |
| `toggle.php` | `POST` | `docente`, `admin` | `{ id }` | Activa o pausa la actividad. `409` si el año está archivado. |
| `quiz.php` | `GET` | Todos | `?activity_id=X` | Preguntas del quiz. A un estudiante que no ha entregado se le ocultan `answer` y `explanation`. |
| `submit.php` | `POST` | `estudiante` | `{ actividad_id, respuesta_texto?, quiz_respuestas? }` | Registra la entrega (solo actividades de su paralelo, de un año activo). Si es quiz, la califica en el servidor, crea `grades` y notifica a estudiante y docente. |

### 3.3 Calificaciones (`/api/grades/`)

| Endpoint | Método | Roles | Parámetros | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `list.php` | `GET` | `docente`, `admin` | `?actividad_id`, `?paralelo_id`, `?anio_lectivo_id` | Entregas con estudiante, paralelo, respuesta, archivo y nota. Docente: solo sus actividades. En años archivados el paralelo se toma de `historial_paralelos`. |
| `assign.php` | `POST` | `docente` | `{ submission_id, nota, retroalimentacion }` | Registra o actualiza la nota manual y notifica al estudiante. `409` si el año está archivado. |
| `student.php` | `GET` | `estudiante` | — | Boleta de calificaciones del estudiante. |
| `export.php` | `GET` | `docente`, `admin` | `?format=excel\|csv\|word`, `?actividad_id`, `?tipo`, `?estado`, `?search`, `?date_from`, `?date_to` | Descarga del reporte de calificaciones. |
| `download_file.php` | `POST` | `docente`, `admin` | `{ filename, ... }` (datos en base64) | Devuelve el archivo generado en el navegador con el nombre y tipo correctos para forzar su descarga. |

### 3.4 Usuarios (`/api/users/`) — solo Admin

| Endpoint | Método | Parámetros | Descripción |
| :--- | :--- | :--- | :--- |
| `list.php` | `GET` | `?rol` | Usuarios con su paralelo (estudiantes) o paralelos (docentes) del año activo. |
| `create.php` | `POST` | `{ nombre, apellido, email, password, rol, paralelo_id?, paralelos? }` | Crea el usuario. `paralelo_id` para estudiantes; `paralelos[]` para docentes. |
| `update.php` | `POST` | `{ id, nombre?, apellido?, email?, rol?, activo?, password?, paralelo_id?, paralelos? }` | Edita datos, estado, paralelo(s) o restablece la contraseña. |
| `delete.php` | `POST` | `{ id }` | Elimina la cuenta (no permite eliminarse a sí mismo). |
| `import.php` | `POST` | `{ estudiantes[{fila, nombre, apellido, email, password?, paralelo?}], paralelo_id_defecto?, actualizar_existentes, dry_run }` | Importación masiva desde Excel (máx. 500 filas). Cada fila recibe un estado: `nuevo`, `existente`, `omitido` o `error`. Con `dry_run: true` solo valida. La importación real es una transacción y devuelve `credenciales` (incluidas las contraseñas generadas para las filas sin contraseña). |

### 3.5 Paralelos (`/api/paralelos/`)

| Endpoint | Método | Roles | Parámetros | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `list.php` | `GET` | Todos | `?anio_lectivo_id` | Admin: todos, con conteos, docentes y estudiantes. Docente: los suyos. Estudiante: el suyo. |
| `save.php` | `POST` | `admin` | `{ id?, nombre, descripcion? }` | Crea (sin `id`) o renombra un paralelo del año activo. Nombre único dentro del año. |
| `delete.php` | `POST` | `admin` | `{ id }` | Elimina el paralelo: sus estudiantes quedan sin paralelo; no se borran actividades, entregas ni notas. |
| `assign.php` | `POST` | `admin` | `{ paralelo_id, estudiantes?: [ids], docentes?: [ids] }` | Define exactamente quiénes forman el paralelo. |

### 3.6 Años Lectivos (`/api/anios/`)

| Endpoint | Método | Roles | Parámetros | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `list.php` | `GET` | `admin`, `docente` | — | Años lectivos, el activo primero. El admin recibe totales por año. |
| `save.php` | `POST` | `admin` | `{ id, nombre, regimen, fecha_inicio, fecha_fin }` | Corrige los datos de un año. |
| `nuevo.php` | `POST` | `admin` | `{ nombre, regimen, fecha_inicio, fecha_fin, paralelos[{nombre, descripcion?}], mantener_docentes, copiar_actividades, desactivar_estudiantes }` | Archiva el año activo, guarda el historial de paralelos, crea el año nuevo con sus paralelos y devuelve un resumen. El año nuevo debe empezar después del actual. |

### 3.7 Notificaciones (`/api/notifications/`)

| Endpoint | Método | Roles | Parámetros | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `list.php` | `GET` | Autenticado | `?limit`, `?all`, `?tipo`, `?unread_only` | Notificaciones del usuario, más recientes primero. |
| `count.php` | `GET` | Autenticado | — | Número de no leídas (para la campana). |
| `read.php` | `POST` | Autenticado | `{ id }` o `{ all: true }` | Marca una o todas como leídas. |
| `broadcast.php` | `POST` | `admin` | `{ titulo, mensaje, destinatarios: todos\|docente\|estudiante, paralelo_id?, enlace? }` | Comunicado masivo; con `paralelo_id` llega solo a los estudiantes y docentes de ese paralelo. |

---

## 4. Esquema de Base de Datos (`sql/schema.sql`)

La base `lengua_literatura_9no` (utf8mb4, InnoDB) tiene **14 tablas**. La definición completa está en [`sql/schema.sql`](../sql/schema.sql); el diagrama ER, en [DIAGRAMAS_UML.md](DIAGRAMAS_UML.md#7-diagrama-entidad-relación-er-de-la-base-de-datos).

| # | Tabla | Propósito | Columnas clave |
| :--- | :--- | :--- | :--- |
| 1 | `anios_lectivos` | Años lectivos; solo uno `activo` | `nombre` (único), `regimen` (`sierra`/`costa`), `fecha_inicio`, `fecha_fin`, `estado` (`activo`/`archivado`), `archivado_en` |
| 2 | `paralelos` | Paralelos de cada año | `anio_lectivo_id` (FK), `nombre`, `descripcion`; único (`anio_lectivo_id`, `nombre`) |
| 3 | `users` | Cuentas | `email` (único), `password_hash`, `rol` (`admin`/`docente`/`estudiante`), `paralelo_id` (FK, solo estudiantes, año activo), `activo` |
| 4 | `activities` | Actividades | `docente_id` (FK), `anio_lectivo_id` (FK), `titulo`, `tipo` (`archivo`/`quiz`/`mixta`), `fecha_inicio`, `fecha_limite`, `nota_maxima`, `activa` |
| 5 | `docente_paralelos` | Docente ↔ paralelos (N:M) | PK (`docente_id`, `paralelo_id`) |
| 6 | `activity_paralelos` | Actividad ↔ paralelos (N:M) | PK (`activity_id`, `paralelo_id`) |
| 7 | `historial_paralelos` | Paralelo de cada estudiante en años archivados | PK (`anio_lectivo_id`, `estudiante_id`), `paralelo_id` |
| 8 | `quiz_templates` | Preguntas del quiz (1:1 con actividad) | `activity_id` (único), `preguntas` JSON `[{question, options[], answer, explanation}]` |
| 9 | `activity_files` | Archivos adjuntos de actividades | `activity_id`, `nombre_archivo`, `ruta_archivo`, `tipo_mime`, `tamano_bytes` |
| 10 | `submissions` | Entregas | `activity_id`, `estudiante_id` (único por par), `respuesta_texto`, `archivo_url`, `quiz_respuestas` JSON, `quiz_score`, `estado` (`pendiente`/`entregada`/`calificada`) |
| 11 | `grades` | Calificaciones (1:1 con entrega) | `submission_id` (único), `docente_id`, `nota`, `retroalimentacion` |
| 12 | `notifications` | Avisos por usuario | `usuario_id`, `tipo`, `titulo`, `mensaje`, `enlace`, `leida` |
| 13 | `sessions` | Reservada para sesiones en BD | `id`, `usuario_id`, `payload`, `last_activity` |
| 14 | `audit_log` | Auditoría y control de intentos de login | `usuario_id`, `accion`, `tabla_afectada`, `registro_id`, `datos_antes`/`datos_despues` JSON, `ip_address` |

**Migraciones para bases existentes** (no borran datos; ejecutar en orden y una sola vez):
1. `sql/migracion_paralelos.sql`: crea `paralelos`, `docente_paralelos`, `activity_paralelos` y `users.paralelo_id`.
2. `sql/migracion_anios_lectivos.sql`: crea `anios_lectivos` (año *2026-2027*, Sierra) y `historial_paralelos`, y asigna ese año a los paralelos y actividades existentes. Si se ejecuta dos veces se detiene con *Duplicate entry* sin dañar nada.

---

## 5. Lógica Compartida del Backend (`api/config/session.php`)

| Grupo | Funciones |
| :--- | :--- |
| Respuestas y entrada | `jsonResponse()`, `getJsonBody()`, `validateRequired()` |
| Sesión y roles | `currentUser()` (revalida cuenta, contraseña e inactividad), `requireAuth()`, `requireRole()` |
| Años lectivos | `activeAnioLectivo()`, `activeAnioId()`, `requireActiveAnio()`, `anioLectivoById()`, `requestedAnioLectivo()`, `validateAnioData()` |
| Solo lectura | `archivedYearError()`, `requireActivityEditable()`, `requireParaleloEditable()` |
| Paralelos | `userParaleloInfo()`, `existingParaleloIds()`, `docenteParaleloIds()`, `setDocenteParalelos()`, `validateActivityParalelos()`, `setActivityParalelos()`, `activityVisibleToStudent()`, `notifyStudentsOfActivity()` |
| Auditoría | `auditLog()` |

Constantes configurables: `SESSION_IDLE_TIMEOUT = 7200`, `LOGIN_MAX_ATTEMPTS = 5`, `LOGIN_LOCKOUT_MINUTES = 15`, `PASSWORD_MIN_LENGTH = 6`.

---

## 6. Módulos JavaScript del Cliente (`/js/modules/`)

| Módulo (global) | Páginas | Responsabilidad |
| :--- | :--- | :--- |
| `auth.js` (`Auth`) | Todas las privadas y login | `login()`, `logout()`, `checkSession()`, `requireRole()`, `guard()`, `roleLabel()`. Interceptor de `fetch` que redirige a `login.html?next=...` ante un `401`. |
| `toast.js` (`Toast`, `ConfirmDialog`) | Todas | `Toast.show(mensaje, tipo)` y `ConfirmDialog.ask({title, message, detail, confirmText, danger})` → `Promise<boolean>`, que reemplaza a `confirm()` y funciona encima de modales de Bootstrap. |
| `dashboardNav.js` | Paneles | Menú lateral móvil y diálogo **Cambiar contraseña**. |
| `theme.js` | Todas | Tema claro/oscuro con `localStorage`. |
| `notifications.js` (`Notifications`) | Paneles | Polling del contador de la campana y bandeja de avisos. |
| `activitiesManager.js` (`ActivitiesManager`) | Docente y admin → actividades | Listado, filtros, creación/edición, constructor de quizzes (`loadSampleQuestions()`), casillas de paralelos y aviso de solo lectura. |
| `gradesManager.js` | Estudiante, docente → calificar | Métricas, filtros y **Quiz Player** del estudiante; centro de calificación del docente. |
| `reportsManager.js` | Docente → reportes | Reportes por año lectivo y paralelo, gráficas y exportación (Excel/CSV/Word). |
| `usersManager.js` (`UsersManager`) | Admin → usuarios | CRUD de usuarios, filtros por rol y paralelo. |
| `studentImport.js` (`StudentImport`) | Admin → usuarios | Plantilla `.xlsx` (hojas *Estudiantes*, *Instrucciones*, *Paralelos*), lectura con SheetJS, vista previa validada, importación y descarga de credenciales. |
| `paralelosManager.js` | Admin → paralelos | Crear, renombrar, eliminar y asignar estudiantes/docentes. |
| `aniosManager.js` | Admin → años lectivos | Ver años, corregir datos e **iniciar año nuevo** (asistente con paralelos y opciones). |
| `anioSelector.js` (`AnioSelector`) | Actividades, reportes | `mount(select, {initialId, onChange})` y `query(anio, prefijo)` para consultar años archivados. |
| `navigation.js`, `modulesModal.js`, `flashcards.js`, `flashcardsRenderer.js`, `essayBuilder.js`, `quizEvaluation.js` | Portal público | Navegación, modales de módulos, flashcards 3D, taller de ensayo y autoevaluación. |

---

## 7. Pruebas

El plan de pruebas y sus resultados están en [DOCUMENTACION_PRUEBAS.md](DOCUMENTACION_PRUEBAS.md) y [RESULTADOS_PRUEBAS.md](RESULTADOS_PRUEBAS.md).
