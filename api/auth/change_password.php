<?php
/**
 * Endpoint: POST /api/auth/change_password.php
 * Permite a cualquier usuario con sesión cambiar su propia contraseña.
 * Cuerpo: { "current_password": "...", "new_password": "..." }
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireAuth();
$data = getJsonBody();
validateRequired($data, ['current_password', 'new_password']);

$current = $data['current_password'];
$new     = $data['new_password'];

if (!is_string($current) || !is_string($new)) {
    jsonResponse(['success' => false, 'error' => 'Datos inválidos.'], 400);
}
if (strlen($new) < PASSWORD_MIN_LENGTH) {
    jsonResponse(['success' => false, 'error' => 'La nueva contraseña debe tener al menos ' . PASSWORD_MIN_LENGTH . ' caracteres.'], 400);
}
if (strlen($new) > 72) {
    jsonResponse(['success' => false, 'error' => 'La nueva contraseña no puede superar los 72 caracteres.'], 400);
}
if ($new === $current) {
    jsonResponse(['success' => false, 'error' => 'La nueva contraseña debe ser diferente de la actual.'], 400);
}

$db   = getDB();
$stmt = $db->prepare('SELECT password_hash FROM users WHERE id = :id');
$stmt->execute([':id' => $user['id']]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify($current, $hash)) {
    auditLog('change_password_fallido', 'users', $user['id']);
    jsonResponse(['success' => false, 'error' => 'La contraseña actual no es correcta.'], 403);
}

$newHash = password_hash($new, PASSWORD_DEFAULT);
$stmt = $db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
$stmt->execute([':hash' => $newHash, ':id' => $user['id']]);

// Esta sesión sigue abierta; las demás sesiones de la cuenta dejan de ser válidas
$_SESSION['pwd_fp'] = passwordFingerprint($newHash);
session_regenerate_id(true);

auditLog('change_password', 'users', $user['id']);

jsonResponse([
    'success' => true,
    'message' => 'Tu contraseña se cambió correctamente.'
]);
