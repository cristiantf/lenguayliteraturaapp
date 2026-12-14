# 🧪 Documentación Técnica de Pruebas (Testing Funcional)

Este documento detalla el **Plan de Pruebas Funcionales** de la Plataforma Educativa Lengua y Literatura 9º EGB.

Las pruebas validan los flujos críticos (*happy paths*) y la respuesta del sistema ante datos inválidos o accesos no permitidos, para los roles Administrador, Docente y Estudiante.

Credenciales de prueba (de `sql/seed.sql`):

| Rol | Correo | Contraseña |
| :--- | :--- | :--- |
| Administrador | `admin@sanlorenzo.edu.ec` | `Admin2026!` |
| Docente | `maria.gonzalez@sanlorenzo.edu.ec` | `Docente2026!` |
| Estudiante (9no A) | `carlos.ramirez@sanlorenzo.edu.ec` | `Est2026!` |

---

## 📋 1. Plan de Casos de Prueba (Test Cases)

### 1.1 Funcionalidad base

| ID | Módulo / Escenario | Acción / Datos de Entrada | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **TC-01** | **Tema Claro / Oscuro** | Clic en `#theme-toggle`. | Cambia `data-theme`, se guarda en `localStorage` y se actualizan los iconos (sol/luna). |
| **TC-02** | **Login (credenciales válidas)** | Ingresar `maria.gonzalez@sanlorenzo.edu.ec` / `Docente2026!`. | 200 OK, sesión PHP iniciada y redirección a `dashboard/docente/index.html`. |
| **TC-03** | **Protección de Rutas** | Abrir `dashboard/admin/index.html` sin sesión o con sesión de estudiante. | `Auth.guard()` rechaza el acceso y redirige a `login.html`; la API responde 401/403. |
| **TC-04** | **Constructor de Quizzes (Docente)** | Nueva actividad tipo quiz, "Preguntas de Muestra", marcar un paralelo y guardar. | Se cargan 4 preguntas de 9no con opciones, respuesta y explicación. Se guarda en `activities`, `quiz_templates` y `activity_paralelos`. |
| **TC-05** | **Seguridad en Quizzes** | `GET api/activities/quiz.php` como estudiante que no ha entregado. | Las preguntas llegan sin `answer` ni `explanation`. |
| **TC-06** | **Auto-Calificación de Quiz** | El estudiante responde y pulsa "Enviar y Calificar". | `submit.php` califica en el servidor, crea la entrega `calificada` y la nota, y muestra la pantalla de celebración 🎉. |
| **TC-07** | **Filtros Panel Estudiante** | Pestaña "⏳ Pendientes" o buscador. | La lista se filtra en el cliente sin recargar. |
| **TC-08** | **Notificaciones** | Completar un quiz como estudiante. | Notificación al estudiante con su nota y al docente con la entrega. |
| **TC-09** | **Marcador del Libro Digital (PDF)** | Avanzar a la página 15, cerrar y volver a abrir. | PDF.js vuelve a la página 15 leída de `localStorage`. |
| **TC-10** | **Modo Inmersivo (PDF)** | Pulsar "Modo Inmersivo" y luego `Esc` o ✖. | Se ocultan las barras y luego se restauran. |

### 1.2 Seguridad del inicio de sesión

| ID | Escenario | Acción | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **TC-11** | **Bloqueo por intentos fallidos** | 5 intentos con contraseña incorrecta y un sexto intento. | El sexto responde 429 con los minutos de espera; tras 15 min (o un restablecimiento de contraseña) se puede volver a ingresar. |
| **TC-12** | **Cuenta desactivada con sesión abierta** | El admin desactiva a un estudiante que tiene la sesión abierta. | La siguiente petición del estudiante devuelve 401 y lo lleva a `login.html?next=...`. |
| **TC-13** | **Cambiar contraseña** | Menú → Cambiar contraseña, con la actual correcta y una nueva de 6+ caracteres. | Cambio exitoso; con la actual incorrecta, error; las otras sesiones de la cuenta quedan invalidadas. |
| **TC-14** | **Confirmación propia** | Eliminar un usuario o una actividad. | Aparece `ConfirmDialog` (no el `confirm()` del navegador), usable con teclado y encima de los modales. |

### 1.3 Paralelos

| ID | Escenario | Acción | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **TC-15** | **Crear y asignar paralelo** | Admin crea *9no C* y le asigna estudiantes y un docente. | El paralelo aparece con sus conteos; los estudiantes cambian de paralelo; nombre repetido → 409. |
| **TC-16** | **Visibilidad por paralelo** | Actividad asignada solo a *9no B*; estudiante de *9no A* lista actividades e intenta entregarla. | No la ve y `submit.php` la rechaza (403). |
| **TC-17** | **Paralelos del docente** | El docente intenta asignar una actividad a un paralelo que no es suyo. | La API lo rechaza (400/403). |
| **TC-18** | **Comunicado por paralelo** | Admin envía un comunicado al paralelo *9no A*. | Solo lo reciben los estudiantes y docentes de ese paralelo. |

### 1.4 Años lectivos

| ID | Escenario | Acción | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **TC-19** | **Validaciones del año nuevo** | `nuevo.php` sin paralelos, con fecha de inicio anterior al año actual o con nombre repetido; o llamado por un docente. | 400 / 409 / 403 con mensaje claro; nada cambia. |
| **TC-20** | **Iniciar año nuevo** | Admin inicia *2027-2028* con *9no A* y *9no C*, manteniendo docentes y copiando actividades. | El año anterior queda archivado; `historial_paralelos` guarda el paralelo de cada estudiante; los estudiantes quedan sin paralelo; el docente conserva *9no A*; las actividades copiadas quedan desactivadas. |
| **TC-21** | **Solo lectura del año archivado** | Editar, pausar, eliminar, entregar o calificar una actividad del año archivado; editar uno de sus paralelos. | 409 en todos los casos. |
| **TC-22** | **Consulta de años anteriores** | Selector de año en Actividades y Reportes (o `?anio_lectivo_id=`). | Se muestran los datos del año archivado con `editable: false`, y en calificaciones el paralelo histórico de cada estudiante. |

### 1.5 Importación masiva de estudiantes

| ID | Escenario | Acción | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **TC-23** | **Plantilla** | Usuarios → Importar desde Excel → Descargar plantilla. | Se descarga un `.xlsx` con las hojas *Estudiantes*, *Instrucciones* y *Paralelos* (los del año activo). |
| **TC-24** | **Vista previa** | Subir un archivo con filas válidas, correos repetidos o inválidos, contraseñas cortas, paralelos inexistentes y un correo de docente. | Cada fila aparece como nueva, existente, omitida o con error y su motivo; no se guarda nada (`dry_run`). |
| **TC-25** | **Importación y credenciales** | Confirmar la importación. | Se crean las cuentas válidas en una transacción, se asignan los paralelos y se descarga el Excel de credenciales con las contraseñas generadas. |
| **TC-26** | **Límites y permisos** | Enviar más de 500 filas, o llamar `import.php` como docente. | 400 y 403 respectivamente. |

### 1.6 Adaptación a móvil

| ID | Escenario | Acción | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **TC-27** | **Paneles en móvil** | Abrir login y paneles a 375 px de ancho. | Menú lateral desplegable con ☰, tablas desplazables y modales usables sin desbordes horizontales. |

---

## 🛡️ 2. Pruebas de Seguridad y Resiliencia

*   **Inyección SQL:** todas las entradas se procesan con consultas preparadas de PDO.
*   **Fijación de sesión:** `session_regenerate_id(true)` al iniciar sesión.
*   **Cookie de sesión:** `HttpOnly`, `SameSite=Lax` y `Secure` bajo HTTPS (`api/config/session.php`).
*   **Fuerza bruta:** bloqueo de 15 minutos tras 5 intentos fallidos (TC-11).
*   **Sesiones revocables:** revalidación de la cuenta en cada petición y cierre por 2 h de inactividad (TC-12, TC-13).
*   **Autorización por paralelo y por año:** TC-16, TC-17 y TC-21.

---

## 🔄 3. Ejecución de las Pruebas

1. Levanta el servidor con `php -S localhost:8000`.
2. Carga la base `lengua_literatura_9no` desde `sql/schema.sql` y `sql/seed.sql` (con `--default-character-set=utf8mb4` si usas la consola).
3. Ejecuta los pasos de cada caso y compara con el **Resultado Esperado**.
4. Las pruebas TC-11, TC-12, TC-19 a TC-22 y TC-26 modifican o bloquean datos: al terminar, **vuelve a cargar `sql/seed.sql`** para dejar la base como estaba.

Las pruebas de API pueden automatizarse con `curl` (guardando la cookie con `-c`/`-b`) y las de interfaz con un navegador sin cabeza (Chrome headless).
