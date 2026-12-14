# 📖 Plataforma Educativa Full-Stack de Lengua y Literatura — 9.º Año EGB Superior

[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)](https://developer.mozilla.org/es/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)](https://developer.mozilla.org/es/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/es/docs/Web/JavaScript)
[![PHP](https://img.shields.io/badge/PHP_8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap 5](https://img.shields.io/badge/Bootstrap_5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Institución](https://img.shields.io/badge/Instituci%C3%B3n-U.E.F._San_Lorenzo-4f46e5?style=for-the-badge&logo=book&logoColor=white)](#)
[![Nivel Educativo](https://img.shields.io/badge/Nivel-9no_EGB_Superior-0d9488?style=for-the-badge)](#)
[![Estado](https://img.shields.io/badge/Estado-Producci%C3%B3n-10b981?style=for-the-badge)](#)

---

## 🏫 Presentación Institucional

Bienvenido al repositorio oficial de la **Plataforma Educativa Full-Stack de Lengua y Literatura para Noveno Año de Educación General Básica Superior**, desarrollada para la **Unidad Educativa Fiscomisional San Lorenzo**.

Esta solución tecnológica integra un portal público interactivo de aprendizaje multimedia con una suite completa de **Gestión Académica por Roles (Administrador, Docente y Estudiante)**, organizada por **años lectivos** y **paralelos**, respaldada por un backend en **PHP 8** y base de datos relacional **MySQL / MariaDB**.

- **Repositorio Oficial:** [https://github.com/cristiantf/lenguayliteraturaapp.git](https://github.com/cristiantf/lenguayliteraturaapp.git)

---

## 🎯 Propósito y Enfoque Pedagógico

1. **Aprender haciendo:** Módulos interactivos que cubren el currículo nacional ecuatoriano (La aventura de escribir, Contar lo que pasa, El lenguaje de la ciencia, Opinar y crear).
2. **Evaluación Formativa y Gamificada:** Generador de quizzes dinámicos con preguntas de opción múltiple y **calificación automática en tiempo real** que fomenta la motivación del estudiante con explicaciones pedagógicas paso a paso.
3. **Organización del Trabajo Escolar:** Paneles dedicados para estudiantes con seguimiento de actividades pendientes, entregadas y calificadas, métricas en tiempo real y buscador instantáneo.
4. **Gestión Docente Eficiente:** Constructor visual de cuestionarios, asignación de tareas escritas, rúbrica de calificaciones y retroalimentación personalizada.
5. **Administración y Auditoría:** Control de accesos por roles, gestión de usuarios (incluida la carga masiva desde Excel), paralelos, años lectivos archivables, comunicados y trazabilidad de eventos del sistema.

---

## 🌟 Módulos y Funcionalidades del Sistema

### 1. Portal Público y Recursos Educativos
- **🌓 Tema Claro / Oscuro:** Selector ergonómico con persistencia en `localStorage`.
- **📚 4 Unidades Curriculares 9no EGB:** Guías de estudio, síntesis teórica, vocabulario y contextualización histórica.
- **🃏 Laboratorio 3D de Figuras Literarias:** Flashcards con animación de giro para metáfora, hipérbole, símil, personificación, anáfora, etc.
- **📝 Taller de Ensayo Argumentativo:** Editor interactivo con previsualización en vivo de tema, tesis y argumentos.
- **📖 Lecciones Clave y Libro Digital:** Novela policial, reglas ortográficas, texto expositivo y lector PDF con marcador de página y modo inmersivo.

### 2. Panel de Estudiante (`/dashboard/estudiante/`)
- **📊 Métricas en Tiempo Real:** Contadores de actividades Asignadas, Pendientes, Entregadas y Calificadas.
- **🏫 Solo lo de su paralelo:** El estudiante ve únicamente las actividades asignadas a su paralelo del año lectivo activo.
- **🗂️ Organización de Actividades:** Pestañas de filtrado (`Todas`, `⏳ Pendientes`, `📬 Entregadas`, `⭐ Calificadas`, `⏰ Vencidas`) y buscador en vivo.
- **🚀 Reproductor Dinámico de Quiz** con barra de progreso y **calificación automática inmediata** (nota, porcentaje de aciertos y explicación de cada pregunta).
- **⭐ Boleta de Calificaciones:** Historial de notas y retroalimentación del docente.

### 3. Panel de Docente (`/dashboard/docente/`)
- **🎯 Constructor de Quizzes Auto-Calificables** con preguntas de muestra de 9no EGB a un clic.
- **🏫 Actividades por paralelo:** Cada actividad se asigna a uno o varios de los paralelos del docente.
- **📄 Tareas Escritas / Archivos:** Recepción de ensayos, documentos y desarrollos escritos.
- **📝 Centro de Calificación:** Revisión de entregas, notas manuales y retroalimentación.
- **📈 Reportes:** Filtros por año lectivo y paralelo; exportación a Excel, CSV y Word.
- **🗂️ Años anteriores:** Selector de año lectivo para consultar (en solo lectura) actividades y notas archivadas.
- **🔔 Notificaciones Automáticas** cuando un estudiante entrega una tarea o completa un quiz.

### 4. Panel de Administrador (`/dashboard/admin/`)
- **👥 Gestión de Usuarios (CRUD):** Crear, editar, activar/desactivar y restablecer contraseñas; filtro por rol y por paralelo.
- **📥 Importación masiva de estudiantes desde Excel:** Plantilla `.xlsx` descargable, vista previa validada por el servidor (nuevos, existentes, omitidos, con error), asignación de paralelo, contraseñas generadas automáticamente y descarga de credenciales (hasta 500 filas por archivo).
- **🏫 Paralelos:** Crear, renombrar y eliminar paralelos (ej. *9no A*, *9no B*); asignar estudiantes (uno por estudiante) y docentes (uno o varios por docente).
- **🗓️ Años lectivos:** Régimen Sierra-Amazonía o Costa-Galápagos. Al iniciar un año nuevo, el actual se **archiva en solo lectura** (con paralelos, actividades, entregas y notas), se guarda el historial de paralelos de cada estudiante y se crean los paralelos nuevos; opcionalmente se mantienen los docentes, se copian las actividades como borradores y se desactivan las cuentas de los estudiantes salientes.
- **📢 Comunicados:** Notificaciones masivas a toda la institución, por rol o por paralelo.
- **📋 Supervisión de Actividades** de todos los docentes, con selector de año lectivo.
- **🛡️ Auditoría:** Registro de acciones críticas en la tabla `audit_log`.

### 5. Seguridad y Experiencia de Uso (todos los roles)
- **🔐 Inicio de sesión reforzado:** Bloqueo temporal tras 5 intentos fallidos (15 min), cierre por inactividad (2 h), revalidación de la cuenta en cada petición (si se desactiva o cambia su contraseña, la sesión cae) y regreso a la página solicitada tras volver a ingresar.
- **🔑 Cambiar contraseña** desde el menú de cualquier panel.
- **📱 Diseño adaptable a móvil** con menú lateral desplegable.
- **✅ Ventanas de confirmación propias** (en lugar de `confirm()` del navegador) y avisos tipo *toast*.

---

## 📂 Estructura del Proyecto

```text
Lengua-Literatura-9no/
│
├── index.html                     # Portal Público y Hub de Aprendizaje
├── login.html                     # Portal de Acceso Unificado por Roles
├── .htaccess                      # Configuración Apache y seguridad
│
├── api/                           # Backend API REST en PHP 8 (respuestas JSON)
│   ├── config/
│   │   ├── database.php           # Conexión PDO (credenciales del servidor)
│   │   └── session.php            # Sesión segura, roles, años lectivos, paralelos, auditoría
│   ├── auth/                      # login, check, logout, change_password
│   ├── activities/                # list, create, update, delete, toggle, quiz, submit
│   ├── grades/                    # list, assign, student, export, download_file
│   ├── users/                     # list, create, update, delete, import (Excel)
│   ├── paralelos/                 # list, save, delete, assign
│   ├── anios/                     # list, save, nuevo (archiva el año y crea el siguiente)
│   └── notifications/             # list, count, read, broadcast
│
├── dashboard/                     # Paneles de Control por Rol
│   ├── admin/                     # index, usuarios, paralelos, anios, actividades, notificaciones
│   ├── docente/                   # index, actividades, calificar, reportes
│   └── estudiante/                # index, actividades, calificaciones
│
├── sql/                           # Base de Datos
│   ├── schema.sql                 # Estructura completa (14 tablas)
│   ├── seed.sql                   # Datos de prueba (año 2026-2027, paralelos 9no A y 9no B)
│   ├── migracion_paralelos.sql    # Actualiza una BD anterior: agrega paralelos
│   ├── migracion_anios_lectivos.sql # Actualiza una BD con paralelos: agrega años lectivos
│   └── setup.php                  # Auto-instalación de la base de datos vía navegador
│
├── views/                         # Portal público: modulos, lecciones, taller, figuras, cuestionario, libro
├── contenidosmd/                  # Contenido de estudio en Markdown (guías, fichas, cuestionarios)
│
├── css/
│   ├── base.css, components.css, style.css
│   └── views/                     # dashboard, login, portal, modules, lessons, essay, flashcards, quiz
│
├── js/
│   ├── main.js                    # Inicializador del portal público
│   ├── data/                      # modulesData, quizData, flashcardsData
│   └── modules/                   # auth, toast (Toast + ConfirmDialog), theme, dashboardNav,
│                                  # notifications, activitiesManager, gradesManager, reportsManager,
│                                  # usersManager, studentImport, paralelosManager, aniosManager,
│                                  # anioSelector, navigation, modulesModal, flashcards, essayBuilder…
│
└── docs/                          # Documentación técnica (ver sección siguiente)
```

---

## 🚀 Instalación y Puesta en Marcha

### Requisitos Previos
- **PHP 8.0 o superior** con extensión `pdo_mysql` habilitada.
- **MySQL 5.7+ o MariaDB 10.3+** (ej. XAMPP, WampServer, Laragon o MySQL nativo).
- Navegador web moderno (Chrome, Edge, Firefox, Safari) y conexión a internet (Bootstrap y SheetJS se cargan desde CDN).

### Paso 1: Clonar el Repositorio
```bash
git clone https://github.com/cristiantf/lenguayliteraturaapp.git
cd lenguayliteraturaapp
```

### Paso 2: Configurar la Base de Datos

**Instalación nueva:**
1. Inicia los servicios de Apache y MySQL (ej. XAMPP).
2. Importa en orden los scripts de `/sql/` (el primero crea la base `lengua_literatura_9no`):
   - [`sql/schema.sql`](sql/schema.sql)
   - [`sql/seed.sql`](sql/seed.sql)

   Desde consola, usa siempre el juego de caracteres correcto para no dañar las tildes:
   ```bash
   mysql -u root --default-character-set=utf8mb4 < sql/schema.sql
   mysql -u root --default-character-set=utf8mb4 lengua_literatura_9no < sql/seed.sql
   ```
3. *(Opcional)* También puedes inicializarla desde el navegador: `http://localhost/lenguayliteraturaapp/sql/setup.php`

**Actualizar una base de datos existente (sin perder datos):** ejecuta solo las migraciones que falten, en este orden:
1. [`sql/migracion_paralelos.sql`](sql/migracion_paralelos.sql) — si tu base aún no tiene la tabla `paralelos`.
2. [`sql/migracion_anios_lectivos.sql`](sql/migracion_anios_lectivos.sql) — si aún no tiene la tabla `anios_lectivos`.

> [!NOTE]
> Las credenciales de conexión se configuran en [`api/config/database.php`](api/config/database.php) (por defecto `host: localhost`, `user: root`, contraseña vacía). Para publicar en un hosting con cPanel, sigue [docs/DESPLIEGUE_CPANEL.md](docs/DESPLIEGUE_CPANEL.md).

### Paso 3: Iniciar el Servidor de Desarrollo
```bash
php -S localhost:8000
```
Luego ingresa en tu navegador a `http://localhost:8000`.

### Primeros pasos recomendados (administrador)
1. Revisa el año lectivo en **🗓️ Años lectivos** (el seed crea *2026-2027*, régimen Sierra).
2. Crea los paralelos en **🏫 Paralelos** y asigna los docentes.
3. Carga los estudiantes en **👥 Usuarios → Importar desde Excel** (descarga la plantilla, llénala y súbela).
4. Entrega a cada estudiante sus credenciales (el archivo que descargas al terminar la importación).

---

## 🔑 Credenciales de Acceso de Prueba

El script semilla (`sql/seed.sql`) incluye usuarios demostrativos para cada rol:

| Rol | Correo Electrónico | Contraseña | Panel Asignado |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin@sanlorenzo.edu.ec` | `Admin2026!` | [`/dashboard/admin/`](dashboard/admin/) |
| **Docente** | `maria.gonzalez@sanlorenzo.edu.ec` | `Docente2026!` | [`/dashboard/docente/`](dashboard/docente/) |
| **Estudiante** | `carlos.ramirez@sanlorenzo.edu.ec` (y 4 más, repartidos en 9no A y 9no B) | `Est2026!` | [`/dashboard/estudiante/`](dashboard/estudiante/) |

> [!WARNING]
> Estas contraseñas son públicas (están en este repositorio). Sirven solo para pruebas locales: **cámbialas antes de publicar el sitio**. Cada usuario puede hacerlo desde *Cambiar contraseña* en el menú de su panel.

Para ingresar a los paneles, haz clic en **"Iniciar Sesión"** en la barra de navegación del portal o accede directamente a [`login.html`](login.html).

---

## 📚 Documentación Técnica Detallada

Consulta la carpeta [`/docs`](docs/):

- 🏛️ **[Arquitectura de Software](docs/ARQUITECTURA.md)**: capas cliente-servidor, modelo de años lectivos y paralelos, flujos de datos y principios de seguridad.
- ⚙️ **[Documentación Técnica de APIs](docs/DOCUMENTACION_TECNICA.md)**: catálogo completo de endpoints, esquema de base de datos y módulos JavaScript.
- 📐 **[Diagramas UML y Entidad-Relación](docs/DIAGRAMAS_UML.md)**: casos de uso, ER, secuencias (auto-calificación, cambio de año, importación) y estados.
- 📋 **[Casos de Uso Detallados](docs/CASOS_DE_USO.md)**: especificación formal de CU-01 a CU-15.
- 🛠️ **[Desarrollo de los Paneles](docs/DESARROLLO_PANELES.md)**: qué hace cada pantalla de cada rol.
- 🧪 **[Plan de Pruebas](docs/DOCUMENTACION_PRUEBAS.md)** y **[Resultados de Pruebas](docs/RESULTADOS_PRUEBAS.md)**.
- 🌐 **[Despliegue en cPanel](docs/DESPLIEGUE_CPANEL.md)**: publicación en hosting, migraciones y cierre de año lectivo.

---

## 👥 Créditos y Autoría

- **Institución:** Unidad Educativa Fiscomisional San Lorenzo.
- **Área Académica:** Lengua y Literatura — Educación General Básica Superior (9.º Año).
- **Repositorio Oficial:** [cristiantf/lenguayliteraturaapp](https://github.com/cristiantf/lenguayliteraturaapp.git)
- **Año:** 2026.

---

## 📄 Licencia

Este proyecto educativo está disponible bajo la licencia **MIT**, permitiendo su uso, adaptación y extensión para la comunidad educativa.
