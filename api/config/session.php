<?php
/**
 * Lengua y Literatura 9no EGB - Gestión de Sesiones y Permisos
 * Unidad Educativa Fiscomisional San Lorenzo
 * 
 * Middleware de autenticación y autorización por roles.
 */

// ─── POLÍTICA DE SESIÓN Y ACCESO ────────────────────────────────────────────
const SESSION_IDLE_TIMEOUT   = 7200;  // segundos sin actividad antes de cerrar la sesión (2 h)
const LOGIN_MAX_ATTEMPTS     = 5;     // intentos fallidos permitidos por cuenta
const LOGIN_LOCKOUT_MINUTES  = 15;    // ventana de bloqueo tras superar el límite
const PASSWORD_MIN_LENGTH    = 6;

// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    // Que el servidor no borre la sesión antes del tiempo de inactividad configurado
    ini_set('session.gc_maxlifetime', (string) SESSION_IDLE_TIMEOUT);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,   // solo por HTTPS cuando el sitio lo usa
        'httponly' => true,       // inaccesible desde JavaScript
        'samesite' => 'Lax',      // no se envía en peticiones POST desde otros sitios
    ]);
    session_start();
}

// CORS: solo se aceptan peticiones con credenciales desde el propio dominio
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host   = $_SERVER['HTTP_HOST'] ?? '';
if ($origin !== '' && in_array($origin, ["https://$host", "http://$host"], true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/database.php';

/**
 * Huella de la contraseña guardada en la sesión. Si la contraseña cambia en la
 * base de datos, la huella deja de coincidir y las sesiones abiertas se invalidan.
 */
function passwordFingerprint(string $passwordHash): string {
    return substr(hash('sha256', $passwordHash), 0, 32);
}

/**
 * Valida la sesión actual contra la base de datos.
 * Devuelve el usuario vigente o null; en $reason deja el motivo del rechazo:
 *   none | expired | revoked
 *
 * Los endpoints que el navegador consulta solos (sondeos periódicos) deben definir
 * AUTH_PASSIVE antes de incluir este archivo para no renovar el tiempo de inactividad.
 */
function currentUser(?string &$reason = null): ?array {
    $reason = 'none';
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    // Caducidad por inactividad
    $last = (int) ($_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? 0);
    if ($last > 0 && (time() - $last) > SESSION_IDLE_TIMEOUT) {
        destroyUserSession();
        $reason = 'expired';
        return null;
    }

    // La cuenta debe seguir existiendo, activa y con la misma contraseña
    $stmt = getDB()->prepare('SELECT id, nombre, apellido, email, rol, activo, password_hash FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    $fingerprintOk = !isset($_SESSION['pwd_fp'])
        || ($row && hash_equals($_SESSION['pwd_fp'], passwordFingerprint($row['password_hash'])));

    if (!$row || !$row['activo'] || !$fingerprintOk) {
        destroyUserSession();
        $reason = 'revoked';
        return null;
    }

    // Los datos (incluido el rol) siempre salen de la base de datos, no de la sesión
    $_SESSION['user_nombre']   = $row['nombre'];
    $_SESSION['user_apellido'] = $row['apellido'];
    $_SESSION['user_email']    = $row['email'];
    $_SESSION['user_rol']      = $row['rol'];
    if (!defined('AUTH_PASSIVE')) {
        $_SESSION['last_activity'] = time();
    }

    return [
        'id'       => (int) $row['id'],
        'nombre'   => $row['nombre'],
        'apellido' => $row['apellido'],
        'email'    => $row['email'],
        'rol'      => $row['rol']
    ];
}

/**
 * Paralelo(s) del usuario para mostrarlos en la interfaz:
 * estudiante -> ['paralelo' => {id, nombre} | null]; docente -> ['paralelos' => [{id, nombre}...]].
 */
function userParaleloInfo(array $user): array {
    $db = getDB();
    if ($user['rol'] === 'estudiante') {
        $stmt = $db->prepare('SELECT p.id, p.nombre FROM users u JOIN paralelos p ON p.id = u.paralelo_id WHERE u.id = :id');
        $stmt->execute([':id' => $user['id']]);
        $p = $stmt->fetch();
        return ['paralelo' => $p ? ['id' => (int) $p['id'], 'nombre' => $p['nombre']] : null];
    }
    if ($user['rol'] === 'docente') {
        $stmt = $db->prepare('SELECT p.id, p.nombre FROM docente_paralelos dp JOIN paralelos p ON p.id = dp.paralelo_id WHERE dp.docente_id = :id ORDER BY p.nombre');
        $stmt->execute([':id' => $user['id']]);
        return ['paralelos' => array_map(fn($p) => ['id' => (int) $p['id'], 'nombre' => $p['nombre']], $stmt->fetchAll())];
    }
    return [];
}

/**
 * Verifica que el usuario tenga una sesión activa y vigente.
 * Si no, devuelve un 401 Unauthorized.
 */
function requireAuth(): array {
    $user = currentUser($reason);
    if (!$user) {
        $messages = [
            'expired' => 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.',
            'revoked' => 'Tu sesión ya no es válida. Inicia sesión de nuevo.',
            'none'    => 'No autorizado. Inicia sesión para continuar.'
        ];
        jsonResponse([
            'success' => false,
            'error'   => $messages[$reason],
            'reason'  => $reason
        ], 401);
    }
    return $user;
}

/**
 * Verifica que el usuario tenga uno de los roles permitidos.
 * @param string|array $roles Rol o array de roles permitidos
 */
function requireRole($roles): array {
    $user = requireAuth();
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    if (!in_array($user['rol'], $roles, true)) {
        jsonResponse([
            'success' => false,
            'error'   => 'Acceso denegado. No tienes permisos para esta acción.'
        ], 403);
    }
    
    return $user;
}

/**
 * Establece las variables de sesión del usuario tras login exitoso.
 * $user debe incluir password_hash.
 */
function setUserSession(array $user): void {
    // Regenerar ID de sesión para prevenir session fixation
    session_regenerate_id(true);
    
    $_SESSION['user_id']       = (int) $user['id'];
    $_SESSION['user_nombre']   = $user['nombre'];
    $_SESSION['user_apellido'] = $user['apellido'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_rol']      = $user['rol'];
    $_SESSION['login_time']    = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['pwd_fp']        = passwordFingerprint($user['password_hash']);
}

/**
 * Destruye la sesión del usuario.
 */
function destroyUserSession(): void {
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Minutos que faltan para que una cuenta pueda volver a intentar el ingreso.
 * 0 = no está bloqueada. Cuenta los intentos fallidos recientes desde el último
 * ingreso correcto o cambio de contraseña (así el administrador puede desbloquear
 * a alguien asignándole una contraseña nueva).
 */
function loginLockRemaining(string $email, ?int $userId): int {
    try {
        $db = getDB();
        $sinceId = 0;
        if ($userId) {
            $stmt = $db->prepare(
                "SELECT MAX(id) FROM audit_log
                 WHERE tabla_afectada = 'users' AND registro_id = :id
                   AND accion IN ('login', 'update_user', 'change_password')"
            );
            $stmt->execute([':id' => $userId]);
            $sinceId = (int) $stmt->fetchColumn();
        }

        $sql = "SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(created_at), NOW()) AS age
                FROM audit_log
                WHERE accion = 'login_fallido'
                  AND created_at > NOW() - INTERVAL " . LOGIN_LOCKOUT_MINUTES . " MINUTE
                  AND JSON_UNQUOTE(JSON_EXTRACT(datos_antes, '$.email')) = :email";
        $params = [':email' => $email];
        if ($sinceId > 0) {
            $sql .= ' AND id > :since';
            $params[':since'] = $sinceId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        if ((int) $row['n'] < LOGIN_MAX_ATTEMPTS) {
            return 0;
        }
        $remaining = LOGIN_LOCKOUT_MINUTES * 60 - (int) $row['age'];
        return max(1, (int) ceil($remaining / 60));
    } catch (PDOException $e) {
        error_log('Login lock check error: ' . $e->getMessage());
        return 0; // ante un fallo de consulta no se deja a nadie fuera
    }
}

// ─── PARALELOS ──────────────────────────────────────────────────────────────

/**
 * Convierte lo recibido (arreglo, número o texto "1,2") en una lista de IDs
 * enteros positivos sin repetir.
 */
function normalizeIdList($value): array {
    if ($value === null || $value === '') return [];
    if (!is_array($value)) $value = explode(',', (string) $value);
    $ids = [];
    foreach ($value as $v) {
        if (is_array($v)) continue;
        $n = (int) $v;
        if ($n > 0) $ids[$n] = $n;
    }
    return array_values($ids);
}

/** IDs de paralelos que existen, de entre los recibidos. */
function existingParaleloIds(array $ids): array {
    if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = getDB()->prepare("SELECT id FROM paralelos WHERE id IN ($in)");
    $stmt->execute($ids);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Paralelo del estudiante (o null si no tiene). */
function studentParaleloId(int $userId): ?int {
    $stmt = getDB()->prepare('SELECT paralelo_id FROM users WHERE id = :id');
    $stmt->execute([':id' => $userId]);
    $id = $stmt->fetchColumn();
    return $id ? (int) $id : null;
}

/** Paralelos que tiene asignados un docente. */
function docenteParaleloIds(int $userId): array {
    $stmt = getDB()->prepare('SELECT paralelo_id FROM docente_paralelos WHERE docente_id = :id');
    $stmt->execute([':id' => $userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Reemplaza los paralelos de un docente. */
function setDocenteParalelos(int $userId, array $paraleloIds): void {
    $db = getDB();
    $db->prepare('DELETE FROM docente_paralelos WHERE docente_id = :id')->execute([':id' => $userId]);
    $ins = $db->prepare('INSERT INTO docente_paralelos (docente_id, paralelo_id) VALUES (:d, :p)');
    foreach ($paraleloIds as $pid) {
        $ins->execute([':d' => $userId, ':p' => $pid]);
    }
}

/** Reemplaza los paralelos de una actividad. */
function setActivityParalelos(int $activityId, array $paraleloIds): void {
    $db = getDB();
    $db->prepare('DELETE FROM activity_paralelos WHERE activity_id = :id')->execute([':id' => $activityId]);
    $ins = $db->prepare('INSERT INTO activity_paralelos (activity_id, paralelo_id) VALUES (:a, :p)');
    foreach ($paraleloIds as $pid) {
        $ins->execute([':a' => $activityId, ':p' => $pid]);
    }
}

/** ¿La actividad está asignada al paralelo del estudiante? */
function activityVisibleToStudent(int $activityId, int $studentId): bool {
    $stmt = getDB()->prepare(
        'SELECT 1 FROM activity_paralelos ap
         JOIN users u ON u.paralelo_id = ap.paralelo_id
         WHERE ap.activity_id = :a AND u.id = :u LIMIT 1'
    );
    $stmt->execute([':a' => $activityId, ':u' => $studentId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Valida los paralelos elegidos para una actividad.
 * El docente solo puede usar los suyos; el administrador, cualquiera que exista.
 * Termina la petición con un error si la lista no es válida.
 */
function validateActivityParalelos($raw, array $user): array {
    $ids = normalizeIdList($raw);
    if (!$ids) {
        jsonResponse(['success' => false, 'error' => 'Selecciona al menos un paralelo para la actividad.'], 400);
    }
    $allowed = $user['rol'] === 'admin' ? existingParaleloIds($ids) : docenteParaleloIds((int) $user['id']);
    $invalid = array_diff($ids, $allowed);
    if ($invalid) {
        jsonResponse(['success' => false, 'error' => $user['rol'] === 'admin'
            ? 'Alguno de los paralelos seleccionados no existe.'
            : 'Solo puedes asignar actividades a los paralelos que tienes a cargo.'], 403);
    }
    return $ids;
}

/** Notifica a los estudiantes activos de los paralelos de una actividad. */
function notifyStudentsOfActivity(int $activityId, string $tipo, string $titulo, string $mensaje, ?string $enlace = null): void {
    try {
        $stmt = getDB()->prepare(
            "SELECT DISTINCT u.id FROM users u
             JOIN activity_paralelos ap ON ap.paralelo_id = u.paralelo_id
             WHERE ap.activity_id = :a AND u.rol = 'estudiante' AND u.activo = TRUE"
        );
        $stmt->execute([':a' => $activityId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $sid) {
            createNotification((int) $sid, $tipo, $titulo, $mensaje, $enlace);
        }
    } catch (PDOException $e) {
        error_log('Notify Activity Students Error: ' . $e->getMessage());
    }
}

/**
 * Obtiene el cuerpo JSON de la petición.
 */
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return !empty($_POST) ? $_POST : [];
    }
    $data = json_decode($raw, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        if (!empty($_POST)) return $_POST;
        jsonResponse([
            'success' => false,
            'error'   => 'Cuerpo de la petición no es JSON válido.'
        ], 400);
    }
    
    return $data ?? [];
}

/**
 * Alias de getJsonBody
 */
function getJsonInput(): array {
    return getJsonBody();
}

/**
 * Valida que los campos requeridos estén presentes en un array.
 */
function validateRequired(array $data, array $fields): void {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        jsonResponse([
            'success' => false,
            'error'   => 'Campos requeridos faltantes: ' . implode(', ', $missing)
        ], 400);
    }
}

/**
 * Crea una notificación para un usuario.
 */
function createNotification(int $userId, string $tipo, string $titulo, string $mensaje, ?string $enlace = null): void {
    try {
        $db = getDB();
        $stmt = $db->prepare(
            'INSERT INTO notifications (usuario_id, tipo, titulo, mensaje, enlace)
             VALUES (:uid, :tipo, :titulo, :mensaje, :enlace)'
        );
        $stmt->execute([
            ':uid'     => $userId,
            ':tipo'    => $tipo,
            ':titulo'  => $titulo,
            ':mensaje' => $mensaje,
            ':enlace'  => $enlace
        ]);
    } catch (PDOException $e) {
        error_log('Notification Error: ' . $e->getMessage());
    }
}

/**
 * Envía notificación a todos los estudiantes activos.
 */
/** @deprecated Usar notifyStudentsOfActivity() para respetar los paralelos. */
function notifyAllStudents(string $tipo, string $titulo, string $mensaje, ?string $enlace = null): void {
    try {
        $db = getDB();
        $stmt = $db->query("SELECT id FROM users WHERE rol = 'estudiante' AND activo = TRUE");
        $students = $stmt->fetchAll();
        
        foreach ($students as $student) {
            createNotification($student['id'], $tipo, $titulo, $mensaje, $enlace);
        }
    } catch (PDOException $e) {
        error_log('Notify Students Error: ' . $e->getMessage());
    }
}
