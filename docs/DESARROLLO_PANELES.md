# 🛠️ Desarrollo y Estructura del Proyecto: Plataforma Educativa Lengua y Literatura 9º EGB

Este documento detalla el desarrollo y la estructura de las diferentes partes del proyecto, con énfasis en los paneles de control (dashboards) de cada rol: **Administrador**, **Docente** y **Estudiante**.

---

## 1. Arquitectura General del Proyecto

La plataforma sigue una arquitectura en capas con una API REST (detalle en [ARQUITECTURA.md](ARQUITECTURA.md)):
- **Frontend (Presentación):** HTML5, CSS3 y JavaScript sin framework. Bootstrap 5 para una interfaz responsiva (con menú lateral desplegable en móvil) y SheetJS para leer y generar archivos Excel. Se comunica con el servidor mediante `fetch`.
- **Backend (API REST):** PHP 8. Un archivo por operación en `api/`, con la lógica común (sesión, roles, años lectivos, paralelos, auditoría) en `api/config/session.php`.
- **Base de Datos (Persistencia):** MySQL / MariaDB con PDO y consultas preparadas.

### Organización académica
Toda la información se organiza por **año lectivo** (solo uno activo) y por **paralelo** (ej. *9no A*, *9no B*):
- Cada estudiante pertenece a un paralelo; cada docente puede tener varios; cada actividad se asigna a uno o varios.
- Al iniciar un año nuevo, el anterior queda **archivado en solo lectura** y se puede seguir consultando.

### Elementos comunes a todos los paneles
- **Barra lateral** con el nombre, el rol y, según el caso, el paralelo del usuario; en móvil se abre con el botón ☰.
- **Campana de notificaciones** con contador actualizado periódicamente.
- **Cambiar contraseña** desde el menú (pide la contraseña actual).
- **Avisos (`Toast`) y ventanas de confirmación propias (`ConfirmDialog`)** en lugar de `alert()`/`confirm()`.
- **Sesión protegida:** si caduca (2 h sin actividad) o la cuenta se desactiva, el usuario vuelve al login y, al ingresar, regresa a la página donde estaba.

---

## 2. Los Paneles de Control (Dashboards)

Se encuentran en la carpeta `dashboard/` y cada página verifica el rol con `Auth.guard()` antes de mostrarse.

### 2.1 Panel de Administrador (`/dashboard/admin/`)

| Página | Función |
| :--- | :--- |
| `index.html` | Métricas globales: usuarios activos, actividades y estadísticas de uso. |
| `usuarios.html` | CRUD de usuarios: crear, editar, activar/desactivar, restablecer contraseñas y asignar paralelo (estudiantes) o paralelos (docentes). Filtros por rol y paralelo. Botón **Importar desde Excel**: descarga de plantilla, vista previa validada (nuevos, existentes, omitidos, errores), importación y descarga de credenciales. |
| `paralelos.html` | Crear, renombrar y eliminar paralelos del año activo; asignar estudiantes y docentes a cada uno. Muestra el número de estudiantes y los docentes de cada paralelo. |
| `anios.html` | Años lectivos (el activo y los archivados con sus totales). Permite corregir nombre, régimen o fechas e **iniciar un año nuevo** con un asistente: paralelos nuevos, mantener docentes, copiar actividades como borradores y desactivar a los estudiantes salientes. |
| `actividades.html` | Supervisión de las actividades de todos los docentes, con selector de año lectivo; los años archivados se muestran en solo lectura. |
| `notificaciones.html` | Comunicados masivos a todos, solo docentes o solo estudiantes, y opcionalmente a un paralelo. |

### 2.2 Panel de Docente (`/dashboard/docente/`)

| Página | Función |
| :--- | :--- |
| `index.html` | Resumen: tareas por calificar, entregas recientes y promedios. |
| `actividades.html` | Crear y editar tareas escritas y quizzes. El **Constructor de Quizzes** permite redactar preguntas de opción múltiple, marcar la correcta, añadir la explicación o cargar preguntas de muestra. Cada actividad se asigna a uno o varios de los paralelos del docente. Selector de año lectivo para consultar años anteriores en solo lectura. |
| `calificar.html` | Revisión de entregas: respuestas, archivos, nota manual y retroalimentación. |
| `reportes.html` | Analítica de rendimiento con filtros por año lectivo y paralelo; exportación a Excel, CSV y Word. |

### 2.3 Panel de Estudiante (`/dashboard/estudiante/`)

| Página | Función |
| :--- | :--- |
| `index.html` | Agenda: tareas pendientes, fechas de vencimiento, últimos logros y su paralelo. |
| `actividades.html` | Actividades de su paralelo con filtros (`Pendientes`, `Entregadas`, `Calificadas`, `Vencidas`) y buscador. Desde aquí se abren los **Quizzes Interactivos**, con calificación automática y retroalimentación pregunta por pregunta. |
| `calificaciones.html` | Boleta de notas con las observaciones del docente. |

---

## 3. Módulos Adicionales y Portal Público

- **Páginas educativas (`/views/`):** módulos curriculares, lecciones, taller de ensayo, laboratorio de figuras literarias, cuestionario de autoevaluación y libro digital (lector PDF).
- **Contenido de estudio (`/contenidosmd/`):** guías, fichas y cuestionarios en Markdown.
- **Control de acceso:** se combina la verificación en PHP (`requireRole()`, que es la que realmente protege los datos) con la verificación en JavaScript (`Auth.guard()`), que evita mostrar pantallas de otro rol.
