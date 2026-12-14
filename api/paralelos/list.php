<?php
/**
 * Endpoint: GET /api/paralelos/list.php
 * Admin: todos los paralelos con conteos, docentes y estudiantes.
 * Docente: los paralelos que tiene a cargo.  Estudiante: su paralelo.
 * Admin y docente pueden pedir un año archivado con ?anio_lectivo_id=N (por defecto, el activo).
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireAuth();
$db   = getDB();
$anio = $user['rol'] === 'estudiante' ? activeAnioLectivo() : requestedAnioLectivo();
$anioId   = $anio ? $anio['id'] : 0;
$editable = $anio !== null && $anio['estado'] === 'activo';

// En un año archivado los estudiantes se cuentan desde el historial
$conteoEstudiantes = $editable
    ? "(SELECT COUNT(*) FROM users u WHERE u.paralelo_id = p.id AND u.rol = 'estudiante')"
    : "(SELECT COUNT(*) FROM historial_paralelos h WHERE h.paralelo_id = p.id)";

$base = "SELECT p.id, p.nombre, p.descripcion, p.created_at,
            $conteoEstudiantes AS total_estudiantes,
            (SELECT COUNT(*) FROM activity_paralelos ap WHERE ap.paralelo_id = p.id) AS total_actividades
         FROM paralelos p";

if ($user['rol'] === 'admin') {
    $stmt = $db->prepare("$base WHERE p.anio_lectivo_id = :anio ORDER BY p.nombre");
    $stmt->execute([':anio' => $anioId]);
} elseif ($user['rol'] === 'docente') {
    $stmt = $db->prepare("$base JOIN docente_paralelos dp ON dp.paralelo_id = p.id
                          WHERE dp.docente_id = :uid AND p.anio_lectivo_id = :anio ORDER BY p.nombre");
    $stmt->execute([':uid' => $user['id'], ':anio' => $anioId]);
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

$response = [
    'success'      => true,
    'anio_lectivo' => $anio,
    'editable'     => $editable,
    'paralelos'    => $paralelos,
    'total'        => count($paralelos),
];

if ($user['rol'] === 'admin' && $editable) {
    $response['estudiantes_sin_paralelo'] = (int) $db->query(
        "SELECT COUNT(*) FROM users WHERE rol = 'estudiante' AND activo = TRUE AND paralelo_id IS NULL"
    )->fetchColumn();
}

jsonResponse($response);
