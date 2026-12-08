<?php
/**
 * Endpoint: POST /api/auth/login.php
 * Autentica al usuario con email y contraseña.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$data = getJsonBody();
validateRequired($data, ['email', 'password']);

if (!is_string($data['email']) || !is_string($data['password'])) {
    jsonResponse(['success' => false, 'error' => 'Correo electrónico o contraseña incorrectos.'], 400);
}

$email    = mb_substr(trim(strtolower($data['email'])), 0, 255);
$password = $data['password'];

// Buscar usuario por email
$db   = getDB();
$stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

// Bloqueo temporal por intentos fallidos
$lockMinutes = loginLockRemaining($email, $user ? (int) $user['id'] : null);
if ($lockMinutes > 0) {
    jsonResponse([
        'success' => false,
        'error'   => "Demasiados intentos fallidos. Espera {$lockMinutes} minuto(s) e inténtalo de nuevo, o pide al administrador que restablezca tu contraseña.",
        'reason'  => 'locked'
    ], 429);
}

// Se verifica siempre una contraseña (aunque el correo no exista) para que la
// respuesta tarde lo mismo y no delate qué correos están registrados.
$dummyHash  = '$2y$10$CxF.4Xcdn3PSu/mYk.KGzeSUNtuPjJLRW6JSnuhW9.MnhniK5VB8K';
$passwordOk = password_verify($password, $user ? $user['password_hash'] : $dummyHash) && $user;

if (!$passwordOk) {
    auditLog('login_fallido', 'users', $user ? (int) $user['id'] : null, ['email' => $email]);
    jsonResponse(['success' => false, 'error' => 'Correo electrónico o contraseña incorrectos.'], 401);
}

// Solo quien conoce la contraseña se entera de que la cuenta está desactivada
if (!$user['activo']) {
    jsonResponse(['success' => false, 'error' => 'Tu cuenta ha sido desactivada. Contacta al administrador.'], 403);
}

// Login exitoso
setUserSession($user);
auditLog('login', 'users', (int) $user['id']);

jsonResponse([
    'success' => true,
    'user'    => [
        'id'       => (int) $user['id'],
        'nombre'   => $user['nombre'],
        'apellido' => $user['apellido'],
        'email'    => $user['email'],
        'rol'      => $user['rol']
    ],
    'redirect' => match($user['rol']) {
        'admin'      => '/dashboard/admin/',
        'docente'    => '/dashboard/docente/',
        'estudiante' => '/dashboard/estudiante/',
        default      => '/'
    }
]);
