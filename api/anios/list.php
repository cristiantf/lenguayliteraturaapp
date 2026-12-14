<?php
/**
 * Endpoint: GET /api/anios/list.php
 * Lista los años lectivos (el activo primero). Admin y docente.
 * El administrador recibe además los totales de cada año.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireRole(['admin', 'docente']);
$db   = getDB();

$rows = $db->query("SELECT * FROM anios_lectivos ORDER BY (estado = 'activo') DESC, fecha_inicio DESC, id DESC")->fetchAll();
$anios = array_map('formatAnioLectivo', $rows);

if ($user['rol'] === 'admin') {
    $stats = $db->prepare(
        "SELECT
            (SELECT COUNT(*) FROM paralelos p WHERE p.anio_lectivo_id = :a1) AS paralelos,
            (SELECT COUNT(*) FROM activities a WHERE a.anio_lectivo_id = :a2) AS actividades,
            (SELECT COUNT(*) FROM submissions s JOIN activities a ON a.id = s.activity_id WHERE a.anio_lectivo_id = :a3) AS entregas,
            (SELECT COUNT(*) FROM submissions s JOIN activities a ON a.id = s.activity_id
              WHERE a.anio_lectivo_id = :a4 AND s.estado = 'calificada') AS calificadas,
            (SELECT COUNT(DISTINCT dp.docente_id) FROM docente_paralelos dp JOIN paralelos p ON p.id = dp.paralelo_id
              WHERE p.anio_lectivo_id = :a5) AS docentes"
    );
    $alumnosActivo = $db->prepare(
        "SELECT COUNT(*) FROM users u JOIN paralelos p ON p.id = u.paralelo_id
         WHERE u.rol = 'estudiante' AND p.anio_lectivo_id = :a"
    );
    $alumnosHist = $db->prepare('SELECT COUNT(*) FROM historial_paralelos WHERE anio_lectivo_id = :a');

    foreach ($anios as &$a) {
        $id = $a['id'];
        $stats->execute([':a1' => $id, ':a2' => $id, ':a3' => $id, ':a4' => $id, ':a5' => $id]);
        $a['totales'] = array_map('intval', $stats->fetch());
        $q = $a['estado'] === 'activo' ? $alumnosActivo : $alumnosHist;
        $q->execute([':a' => $id]);
        $a['totales']['estudiantes'] = (int) $q->fetchColumn();

        $p = $db->prepare('SELECT nombre, descripcion FROM paralelos WHERE anio_lectivo_id = :a ORDER BY nombre');
        $p->execute([':a' => $id]);
        $a['paralelos'] = $p->fetchAll();
    }
    unset($a);
}

jsonResponse([
    'success' => true,
    'activo'  => activeAnioLectivo(),
    'anios'   => $anios,
]);
