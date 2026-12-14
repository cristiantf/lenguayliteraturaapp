<?php
/**
 * Endpoint: GET /api/paralelos/list.php
 * Admin: todos los paralelos con conteos, docentes y estudiantes.
 * Docente: los paralelos que tiene a cargo.  Estudiante: su paralelo.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireAuth();
$db   = getDB();

$base = "SELECT p.id, p.nombre, p.descripcion, p.created_at,
            (SELECT COUNT(*) FROM users u WHERE u.paralelo_id = p.id AND u.rol = 'estudiante') AS total_estudiantes,
            (SELECT COUNT(*) FROM activity_paralelos ap WHERE ap.paralelo_id = p.id) AS total_actividades
         FROM paralelos p";

if ($user['rol'] === 'admin') {
    $stmt = $db->query("$base ORDER BY p.nombre");
} elseif ($user['rol'] === 'docente') {
    $stmt = $db->prepare("$base JOIN docente_paralelos dp ON dp.paralelo_id = p.id WHERE dp.docente_id = :uid ORDER BY p.nombre");
    $stmt->execute([':uid' => $user['id']]);
} else {
    $stmt = $db->prepare("$base JOIN users me ON me.paralelo_id = p.id WHERE me.id = :uid");
    $stmt->execute([':uid' => $user['id']]);
}
$paralelos = $stmt->fetchAll();

// Docentes de cada paralelo (todos los roles pueden ver quién enseña en su paralelo)
$ids = array_column($paralelos, 'id');
$docentes = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT dp.paralelo_id, u.id, u.nombre, u.apellido
                          FROM docente_paralelos dp JOIN users u ON u.id = dp.docente_id
                          WHERE dp.paralelo_id IN ($in) ORDER BY u.apellido, u.nombre");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $d) {
        $docentes[$d['paralelo_id']][] = ['id' => (int) $d['id'], 'nombre' => $d['nombre'] . ' ' . $d['apellido']];
    }
}

foreach ($paralelos as &$p) {
    $p['id']                = (int) $p['id'];
    $p['total_estudiantes'] = (int) $p['total_estudiantes'];
    $p['total_actividades'] = (int) $p['total_actividades'];
    $p['docentes']          = $docentes[$p['id']] ?? [];
}
unset($p);

$response = ['success' => true, 'paralelos' => $paralelos, 'total' => count($paralelos)];

if ($user['rol'] === 'admin') {
    $response['estudiantes_sin_paralelo'] = (int) $db->query(
        "SELECT COUNT(*) FROM users WHERE rol = 'estudiante' AND paralelo_id IS NULL"
    )->fetchColumn();
}

jsonResponse($response);
