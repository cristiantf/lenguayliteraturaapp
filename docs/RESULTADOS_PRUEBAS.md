# 📊 Resultados de Ejecución de Pruebas Funcionales

Este documento consolida los resultados de la ejecución del Plan de Pruebas definido en [DOCUMENTACION_PRUEBAS.md](DOCUMENTACION_PRUEBAS.md).

| Ejecución | Fecha | Entorno | Alcance |
| :--- | :--- | :--- | :--- |
| **1** | 16 de septiembre de 2026 | Localhost (`php -S localhost:8000`) | TC-01 a TC-10 (pruebas manuales). |
| **2** | 8 y 14 de diciembre de 2026 | Localhost (`php -S localhost:8000`) + MariaDB (XAMPP) | TC-11 a TC-27 y reverificación de TC-02 a TC-06, con scripts `curl` contra la API y Chrome sin cabeza (escritorio y 375 px). Al terminar se volvió a cargar `sql/seed.sql`. |

---

## 📈 Resumen

| | Ejecución 1 | Ejecución 2 |
| :--- | :--- | :--- |
| Casos ejecutados | 10 | 22 (17 nuevos + 5 reverificados) |
| Aprobados (PASS) | 10 | 22 |
| Fallidos (FAIL) | 0 | 0 |

TC-01, TC-07, TC-08, TC-09 y TC-10 no se volvieron a ejecutar en diciembre; su último resultado es el de la ejecución 1.

**Defectos encontrados y corregidos durante la ejecución 2** (antes de registrar el PASS final):
- El docente no podía crear actividades desde la interfaz porque faltaba `fecha_inicio`; ahora se usa la fecha actual por defecto.
- La etiqueta del paralelo no aparecía en la barra lateral fuera de la página de inicio; se centralizó en `Auth.roleLabel()`.
- La ventana de confirmación perdía el foco del teclado sobre los modales de Bootstrap; ahora se monta dentro del modal abierto.
- Los reportes mostraban notas de ejemplo cuando la API fallaba; ahora muestran la lista vacía y un aviso de error.

---

## 📋 Detalle de Resultados

### Ejecución 1 — Funcionalidad base (16-sep-2026)

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-01 Tema Claro / Oscuro | ✅ PASS | `data-theme` cambia de `light` a `dark` y se mantiene al recargar (persistencia en `localStorage`) sin parpadeo. |
| TC-02 Login | ✅ PASS | `api/auth/login.php` devuelve 200, se crea la cookie de sesión y se redirige a `/dashboard/docente/index.html`. *(En la ejecución 1 se usaron credenciales de demostración que ya no existen; ver ejecución 2.)* |
| TC-03 Protección de rutas | ✅ PASS | Al forzar la URL de `dashboard/admin/` sin sesión o con sesión de estudiante, se redirige a `login.html` antes de mostrar contenido. |
| TC-04 Constructor de quizzes | ✅ PASS | "Preguntas de Muestra" inyecta 4 preguntas; `create.php` responde 201 y los datos quedan en `activities` y `quiz_templates`. |
| TC-05 Seguridad en quizzes | ✅ PASS | La respuesta de `quiz.php?activity_id=1` como estudiante incluye `options` pero no `answer` ni `explanation`. |
| TC-06 Auto-calificación | ✅ PASS | El servidor devuelve el puntaje, la interfaz muestra nota y retroalimentación y `grades` guarda el registro. |
| TC-07 Filtros del estudiante | ✅ PASS | "⏳ Pendientes" y el buscador filtran la lista en el cliente sin recargar. |
| TC-08 Notificaciones | ✅ PASS | El estudiante recibe "Tienes una nueva calificación" y el docente el aviso de entrega. |
| TC-09 Marcador del libro | ✅ PASS | Tras navegar a la página 15 y recargar, el visor vuelve a la página 15. |
| TC-10 Modo inmersivo | ✅ PASS | La cabecera se oculta y reaparece con ✖ o `Esc`. |

### Ejecución 2 — Reverificación (dic-2026)

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-02 Login | ✅ PASS | `maria.gonzalez@sanlorenzo.edu.ec` / `Docente2026!` → 200 y panel docente. También se probaron correo inexistente, mayúsculas/espacios en el correo, campos vacíos, JSON inválido e intentos de inyección SQL: todos rechazados con mensaje claro. |
| TC-03 Protección de rutas | ✅ PASS | Sin sesión → 401; estudiante → listar/crear usuarios o calificar → 403; docente → listar usuarios → 403. Tras `logout`, la misma cookie ya no sirve. |
| TC-04 Constructor de quizzes | ✅ PASS | Creación desde la interfaz con paralelos marcados; se guardan `activity_paralelos`. |
| TC-05 Seguridad en quizzes | ✅ PASS | Sin cambios respecto a la ejecución 1. |
| TC-06 Auto-calificación | ✅ PASS | Entrega del estudiante de un paralelo asignado: nota creada y notificaciones generadas. |

### Ejecución 2 — Seguridad del inicio de sesión

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-11 Bloqueo por intentos | ✅ PASS | Intentos 1-5 → 401, intento 6 → 429 (*"Espera 15 minuto(s)…"*); durante el bloqueo, incluso la contraseña correcta → 429; tras restablecer la contraseña desde el panel de administración, el login → 200. |
| TC-12 Cuenta desactivada / eliminada | ✅ PASS | Con la sesión abierta, `check.php` y la API responden 401 tras desactivar o eliminar la cuenta; el login de una cuenta desactivada se rechaza. Al cambiar el rol, la sesión toma el rol nuevo. |
| TC-13 Cambiar contraseña | ✅ PASS | Sin sesión → 401; contraseña actual incorrecta o nueva demasiado corta → error; tras el cambio, la sesión vieja de otro navegador queda invalidada y la contraseña anterior ya no sirve. |
| TC-14 Confirmación propia | ✅ PASS | `ConfirmDialog` aparece en lugar de `confirm()` y conserva el foco del teclado cuando se abre encima de un modal de Bootstrap. |

### Ejecución 2 — Paralelos

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-15 Crear y asignar | ✅ PASS | *9no C* creado; estudiantes movidos desde *9no A*; nombre repetido → 409. |
| TC-16 Visibilidad por paralelo | ✅ PASS | El estudiante de otro paralelo no ve la actividad y su entrega es rechazada (403). |
| TC-17 Paralelos del docente | ✅ PASS | Asignar a un paralelo ajeno es rechazado; un docente sin paralelos no puede crear actividades. |
| TC-18 Comunicado por paralelo | ✅ PASS | El comunicado a *9no C* solo genera notificaciones para sus estudiantes y su docente; con `destinatarios: estudiante`, solo para sus estudiantes. |

### Ejecución 2 — Años lectivos

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-19 Validaciones | ✅ PASS | Sin paralelos → 400; inicio anterior al año actual → 400; nombre repetido → 409; fechas invertidas → 400; docente → 403. |
| TC-20 Iniciar año nuevo | ✅ PASS | *2026-2027* archivado y *2027-2028* activo; `historial_paralelos` con el paralelo de cada estudiante; 0 estudiantes con paralelo; la docente conserva *9no A*; actividades copiadas desactivadas. |
| TC-21 Solo lectura | ✅ PASS | Editar, pausar, eliminar, entregar, calificar y modificar paralelos del año archivado → 409. |
| TC-22 Consulta de años anteriores | ✅ PASS | Con `?anio_lectivo_id=1` se listan actividades y calificaciones del año archivado con `editable: false` y el paralelo histórico de cada estudiante; los selectores de año de Actividades y Reportes cargan esos datos. |

### Ejecución 2 — Importación masiva

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-23 Plantilla | ✅ PASS | Se genera el `.xlsx` con las hojas *Estudiantes*, *Instrucciones* y *Paralelos*. |
| TC-24 Vista previa | ✅ PASS | Filas nuevas, existentes, omitidas y con error (correo inválido o repetido, contraseña corta, paralelo inexistente, correo de docente) con su motivo; no se escribe en la base. |
| TC-25 Importación y credenciales | ✅ PASS | Cuentas creadas con su paralelo; contraseñas generadas del tipo `Rfwnte866`; Excel de credenciales generado. |
| TC-26 Límites y permisos | ✅ PASS | Más de 500 filas → 400; docente → 403. |

### Ejecución 2 — Móvil

| ID | Resultado | Evidencia |
| :--- | :--- | :--- |
| TC-27 Paneles en móvil | ✅ PASS | A 375 px: menú ☰ funcional, tablas con desplazamiento propio y modales (incluidos los de paralelos, años e importación) sin desbordes horizontales. |

---

## 🔒 Conclusión

No se detectaron fugas de datos sensibles hacia el cliente. El backend rechaza las acciones de roles no autorizados, las de estudiantes o docentes fuera de su paralelo y cualquier escritura sobre años archivados. Los defectos encontrados en la ejecución 2 se corrigieron antes de cerrar las pruebas.

**Recomendación:** repetir TC-01 y TC-07 a TC-10 en la próxima ejecución, y ejecutar todo el plan en el servidor de producción (HTTPS) después de cada despliegue.
