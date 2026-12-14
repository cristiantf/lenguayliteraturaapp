# 🏛️ Arquitectura del Proyecto: Lengua y Literatura 9.º EGB

Este documento describe la arquitectura técnica, los principios de diseño, el modelo de capas, los flujos de datos y la seguridad de la plataforma educativa interactiva y de gestión académica de **Lengua y Literatura (9.º Año de Educación General Básica Superior)** de la **Unidad Educativa Fiscomisional San Lorenzo**.

---

## 1. Visión General y Estilo Arquitectónico

La plataforma adopta una **Arquitectura en Capas con API REST en PHP**:
1. **Frontend sin framework:** Páginas HTML5, CSS3 con tokens de diseño y JavaScript (ES6+) organizado en módulos globales (`window.Auth`, `window.Toast`, …). Consume la API con `fetch()`. Usa Bootstrap 5.3.3 y, en las pantallas que leen o generan Excel, SheetJS (`xlsx@0.18.5`), ambos desde CDN.
2. **Backend ligero (API REST en PHP 8):** Un archivo PHP por operación (`api/<recurso>/<accion>.php`) que responde JSON. La lógica común (sesión, roles, años lectivos, paralelos, auditoría) vive en `api/config/session.php`.
3. **Persistencia relacional (MySQL / MariaDB):** 14 tablas con integridad referencial, contraseñas con `bcrypt` y columnas `JSON` para plantillas y respuestas de quizzes.

Todo se sirve desde el mismo dominio (frontend y API), lo que permite usar cookies de sesión sin CORS abierto y desplegar en un hosting compartido con cPanel (ver [DESPLIEGUE_CPANEL.md](DESPLIEGUE_CPANEL.md)).

---

## 2. Modelo Arquitectónico de 4 Capas

```mermaid
flowchart TD
    subgraph CAPA_PRESENTACION["1. Capa de Presentación (Cliente / UI)"]
        UI_PORTAL["Portal Público\n(index.html, views/*.html)"]
        UI_LOGIN["Acceso Unificado\n(login.html)"]
        subgraph DASHBOARDS["Paneles de Control (dashboard/)"]
            D_ADMIN["Administrador\n(Usuarios, Importar Excel, Paralelos,\nAños lectivos, Actividades, Comunicados)"]
            D_DOCENTE["Docente\n(Actividades por paralelo, Calificar, Reportes)"]
            D_ESTUDIANTE["Estudiante\n(Actividades, Quiz Player, Notas)"]
        end
        UI_STYLE["css/base.css, components.css, views/dashboard.css"]
    end

    subgraph CAPA_CLIENTE_JS["2. Capa de Controladores de Cliente (js/modules/)"]
        M_AUTH["auth.js\n(sesión, rutas protegidas, interceptor 401)"]
        M_UI["toast.js · dashboardNav.js · theme.js\n(avisos, confirmaciones, menú móvil, contraseña)"]
        M_ACT["activitiesManager.js\n(constructor de quizzes, paralelos)"]
        M_GRADES["gradesManager.js · reportsManager.js\n(quiz player, calificaciones, reportes)"]
        M_ADMIN["usersManager.js · studentImport.js\nparalelosManager.js · aniosManager.js"]
        M_ANIO["anioSelector.js\n(selector de año lectivo)"]
        M_NOTIF["notifications.js\n(polling de alertas)"]
    end

    subgraph CAPA_BACKEND_API["3. Capa de Servicios y API REST (api/)"]
        API_AUTH["/api/auth/\n(login, check, logout, change_password)"]
        API_ACT["/api/activities/\n(list, create, update, delete, toggle, quiz, submit)"]
        API_GRADES["/api/grades/\n(list, assign, student, export, download_file)"]
        API_USERS["/api/users/\n(list, create, update, delete, import)"]
        API_PAR["/api/paralelos/\n(list, save, delete, assign)"]
        API_ANIO["/api/anios/\n(list, save, nuevo)"]
        API_NOTIF["/api/notifications/\n(list, count, read, broadcast)"]
        CORE_SESSION["api/config/session.php\n(sesión, requireRole, año activo,\nsolo lectura, paralelos, auditLog)"]
    end

    subgraph CAPA_PERSISTENCIA["4. Capa de Persistencia (MySQL / MariaDB)"]
        DB_ORG["anios_lectivos · paralelos · historial_paralelos"]
        DB_USERS["users · docente_paralelos"]
        DB_ACT["activities · activity_paralelos · quiz_templates · activity_files"]
        DB_EVAL["submissions · grades"]
        DB_SYS["notifications · sessions · audit_log"]
    end

    UI_PORTAL & UI_LOGIN & DASHBOARDS --> CAPA_CLIENTE_JS
    CAPA_CLIENTE_JS -- "HTTP / JSON (fetch, mismo origen)" --> CAPA_BACKEND_API
    CAPA_BACKEND_API -- "PDO (consultas preparadas)" --> CAPA_PERSISTENCIA
    UI_STYLE -. Estiliza .-> CAPA_PRESENTACION
```

---

## 3. Modelo Organizativo: Años Lectivos y Paralelos

La información académica se organiza en dos niveles:

```mermaid
flowchart LR
    A["Año lectivo\n(2026-2027, activo)"] --> P1["Paralelo 9no A"]
    A --> P2["Paralelo 9no B"]
    P1 --> E1["Estudiantes\n(1 paralelo cada uno)"]
    P1 & P2 --> D["Docente\n(uno o varios paralelos)"]
    P1 & P2 --> ACT["Actividad\n(uno o varios paralelos)"]
    H["Año 2025-2026 (archivado)"] -.solo lectura.-> HP["Paralelos, actividades,\nentregas y notas del año"]
    H -.-> HIST["historial_paralelos\n(paralelo de cada estudiante ese año)"]
```

**Reglas principales:**
- **Un solo año activo** a la vez. Cada paralelo y cada actividad pertenecen a un año (`anio_lectivo_id`).
- **Estudiante:** pertenece a un paralelo del año activo (`users.paralelo_id`). Solo ve las actividades asignadas a ese paralelo.
- **Docente:** puede tener varios paralelos (`docente_paralelos`). Solo puede asignar sus actividades a sus paralelos y solo ve y califica las entregas de sus propias actividades.
- **Actividad:** se asigna a uno o varios paralelos (`activity_paralelos`).
- **Año archivado = solo lectura:** editar, activar/pausar, eliminar, entregar, calificar o modificar paralelos de un año archivado devuelve `409 Conflict`. Los listados aceptan `?anio_lectivo_id=` para consultar años anteriores y responden `editable: false`.
- **Cambio de año (`api/anios/nuevo.php`)**, en una transacción:
  1. Archiva el año activo (`estado = 'archivado'`, `archivado_en`).
  2. Guarda el paralelo de cada estudiante en `historial_paralelos` y deja `users.paralelo_id = NULL`.
  3. Crea el año nuevo y sus paralelos.
  4. Opcional: mantiene los docentes en los paralelos con el mismo nombre, copia las actividades como borradores (desactivadas) y desactiva las cuentas de los estudiantes salientes.

El régimen (`sierra` o `costa`) refleja los dos calendarios del sistema educativo ecuatoriano: Sierra-Amazonía (septiembre a junio) y Costa-Galápagos (mayo a febrero).

---

## 4. Flujo de Datos y Evaluación de Quizzes

```mermaid
sequenceDiagram
    autonumber
    actor Docente
    actor Estudiante
    participant Navegador as Cliente Web (Navegador)
    participant API as API REST PHP (api/activities/)
    participant DB as MySQL (lengua_literatura_9no)

    Docente->>Navegador: Redacta preguntas, elige paralelos
    Navegador->>API: POST /api/activities/create.php (preguntas JSON, paralelos[])
    API->>DB: INSERT activities (año activo) + quiz_templates + activity_paralelos
    API->>DB: INSERT notifications (estudiantes de esos paralelos, si está activa)
    API-->>Docente: 201 Created

    Estudiante->>Navegador: Clic en "🚀 Realizar Quiz Dinámico"
    Navegador->>API: GET /api/activities/quiz.php?activity_id=X
    API->>DB: Verifica que la actividad sea de su paralelo y consulta la plantilla
    API-->>Navegador: Preguntas (sin respuestas correctas ni explicaciones)
    Estudiante->>Navegador: Responde y pulsa "Enviar y Calificar"
    Navegador->>API: POST /api/activities/submit.php (quiz_respuestas)

    Note over API: Comprueba año no archivado y fecha límite.<br/>Evalúa aciertos y calcula la nota proporcional a nota_maxima
    API->>DB: INSERT submissions (estado 'calificada') + grades
    API->>DB: INSERT notifications (estudiante y docente)
    API-->>Navegador: {quiz_score, quiz_feedback, aciertos}
    Navegador-->>Estudiante: Pantalla de celebración 🎉 + desglose didáctico
```

---

## 5. Principios de Seguridad Implementados

1. **Contraseñas:** `password_hash(..., PASSWORD_BCRYPT)` y `password_verify()`. Mínimo 6 caracteres. Cada usuario puede cambiar la suya (`api/auth/change_password.php`, exige la contraseña actual).
2. **Inyección SQL:** Todas las consultas usan sentencias preparadas de PDO.
3. **Sesiones:**
   - Cookie `HttpOnly`, `SameSite=Lax` y `Secure` cuando el sitio se sirve por HTTPS.
   - `session_regenerate_id(true)` al iniciar sesión (evita fijación de sesión).
   - **Revalidación en cada petición** (`currentUser()`): la cuenta debe seguir activa y la contraseña no debe haber cambiado; si no, la sesión se invalida.
   - **Cierre por inactividad** tras 2 horas (`SESSION_IDLE_TIMEOUT`).
4. **Fuerza bruta:** Tras 5 intentos fallidos (`LOGIN_MAX_ATTEMPTS`) la cuenta queda bloqueada 15 minutos (`LOGIN_LOCKOUT_MINUTES`). Los intentos se registran en `audit_log`.
5. **CORS:** La API solo acepta peticiones con credenciales desde el mismo origen.
6. **Autorización por rol y por paralelo:**
   - Backend: `requireAuth()` y `requireRole([...])` devuelven 401/403. Además, los docentes solo operan sobre sus propias actividades y las asignan solo a sus paralelos, y los estudiantes solo acceden a actividades de su paralelo.
   - Cliente: `Auth.requireRole()` consulta `/api/auth/check.php` antes de mostrar una vista privada; un interceptor global de `fetch` redirige a `login.html?next=...` ante cualquier `401` y devuelve al usuario a la página que pedía.
7. **Años archivados en solo lectura:** `requireActivityEditable()` y `requireParaleloEditable()` impiden modificar datos históricos (`409`).
8. **Integridad pedagógica:** `api/activities/quiz.php` elimina `answer` y `explanation` antes de enviar las preguntas a un estudiante que aún no ha entregado.
9. **Importación masiva controlada:** máximo 500 filas, validación fila por fila, vista previa (`dry_run`) sin escribir nada, y la importación real en una sola transacción (si algo falla, no se guarda nada).
10. **Auditoría:** `auditLog()` registra en `audit_log` las acciones críticas (login, usuarios, importaciones, paralelos, años lectivos, actividades, calificaciones) con datos antes/después e IP.
