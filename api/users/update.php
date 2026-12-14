<?php
/**
 * Endpoint: POST|PUT /api/users/update.php
 * Actualiza datos de un usuario. Solo Admin.
 */
require_once __DIR__ . '/../config/session.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'POST'], true)) {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$admin = requireRole('admin');
$data  = getJsonBody();
validateRequired($data, ['id']);

$userId = (int) $data['id'];

$db   = getDB();
$stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(['success' => false, 'error' => 'Usuario no encontrado.'], 404);
}

// Campos actualizables
$nombre   = isset($data['nombre'])   ? trim($data['nombre'])   : $user['nombre'];
$apellido = isset($data['apellido']) ? trim($data['apellido']) : $user['apellido'];
$email    = isset($data['email'])    ? trim(strtolower($data['email'])) : $user['email'];
$rol      = isset($data['rol'])      ? $data['rol']            : $user['rol'];
$activo   = isset($data['activo'])   ? (bool) $data['activo']  : (bool) $user['activo'];

// Validar datos básicos
if ($nombre === '' || $apellido === '') {
    jsonResponse(['success' => false, 'error' => 'Nombre y apellido son obligatorios.'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'error' => 'Formato de correo electrónico inválido.'], 400);
}
if (!empty($data['password']) && strlen($data['password']) < 6) {
    jsonResponse(['success' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres.'], 400);
}

// Un administrador no puede quitarse su propio rol ni desactivarse (evita quedarse sin acceso)
if ($userId === (int) $admin['id'] && ($rol !== 'admin' || !$activo)) {
    jsonResponse(['success' => false, 'error' => 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.'], 403);
}

// Validar rol
if (!in_array($rol, ['admin', 'docente', 'estudiante'])) {
    jsonResponse(['success' => false, 'error' => 'Rol inválido.'], 400);
}

// Validar email único
if ($email !== $user['email']) {
    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :id');
    $stmt->execute([':email' => $email, ':id' => $userId]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'error' => 'Ya existe otro usuario con ese correo.'], 409);
    }
}

// Actualizar contraseña si se envió
$passwordUpdate = '';
$params = [
    ':nombre'   => $nombre,
    ':apellido' => $apellido,
    ':email'    => $email,
    ':rol'      => $rol,
    ':activo'   => $activo ? 1 : 0,
    ':id'       => $userId
];

if (!empty($data['password'])) {
    $passwordUpdate = ', password_hash = :hash';
    $params[':hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
}

$sql = "UPDATE users SET nombre = :nombre, apellido = :apellido, email = :email, rol = :rol, activo = :activo{$passwordUpdate} WHERE id = :id";
$stmt = $db->prepare($sql);
$stmt->execute($params);

// Paralelo(s) según el rol final del usuario
if ($rol === 'estudiante') {
    if (array_key_exists('paralelo_id', $data)) {
        $pid = existingParaleloIds([(int) $data['paralelo_id']]);
        $db->prepare('UPDATE users SET paralelo_id = :p WHERE id = :id')->execute([':p' => $pid[0] ?? null, ':id' => $userId]);
    }
} else {
    $db->prepare('UPDATE users SET paralelo_id = NULL WHERE id = :id')->execute([':id' => $userId]);
}
if ($rol === 'docente') {
    if (array_key_exists('paralelos', $data)) {
        setDocenteParalelos($userId, existingParaleloIds(normalizeIdList($data['paralelos'])));
    }
} elseif ($user['rol'] === 'docente') {
    setDocenteParalelos($userId, []);   // dejó de ser docente
}

if (isset($params[':hash']) && $userId === (int) $admin['id']) {
    $_SESSION['pwd_fp'] = passwordFingerprint($params[':hash']);
}

auditLog('update_user', 'users', $userId, 
    ['nombre' => $user['nombre'], 'email' => $user['email'], 'rol' => $user['rol']],
    ['nombre' => $nombre, 'email' => $email, 'rol' => $rol]
);

jsonResponse([
    'success' => true,
    'message' => "Usuario '{$nombre} {$apellido}' actualizado correctamente."
]);
