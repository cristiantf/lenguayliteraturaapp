<?php
/**
 * Endpoint: GET /api/users/list.php
 * Lista usuarios del sistema. Solo Admin.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireRole('admin');

$db = getDB();

// Filtro opcional por rol
$rol = $_GET['rol'] ?? null;

$select = "SELECT u.id, u.nombre, u.apellido, u.email, u.rol, u.activo, u.created_at, u.updated_at,
                  u.paralelo_id, p.nombre AS paralelo_nombre,
                  (SELECT GROUP_CONCAT(dp.paralelo_id ORDER BY dp.paralelo_id) FROM docente_paralelos dp
                     JOIN paralelos dpp ON dpp.id = dp.paralelo_id AND dpp.anio_lectivo_id = :anio
                    WHERE dp.docente_id = u.id) AS docente_paralelos
           FROM users u LEFT JOIN paralelos p ON p.id = u.paralelo_id";

if ($rol && in_array($rol, ['admin', 'docente', 'estudiante'])) {
    $stmt = $db->prepare("$select WHERE u.rol = :rol ORDER BY u.created_at DESC");
    $stmt->execute([':rol' => $rol, ':anio' => activeAnioId() ?? 0]);
} else {
    $stmt = $db->prepare("$select ORDER BY u.created_at DESC");
    $stmt->execute([':anio' => activeAnioId() ?? 0]);
}

$users = $stmt->fetchAll();
foreach ($users as &$u) {
    $u['paralelo_id'] = $u['paralelo_id'] !== null ? (int) $u['paralelo_id'] : null;
    $u['docente_paralelos'] = $u['docente_paralelos'] ? array_map('intval', explode(',', $u['docente_paralelos'])) : [];
}
unset($u);

jsonResponse([
    'success' => true,
    'users'   => $users,
    'total'   => count($users)
]);
