<?php
/**
 * Endpoint: GET /api/activities/list.php
 * Lista actividades. Docentes ven las suyas; Estudiantes ven las activas; Admin ve todas.
 * Admin y docente pueden pedir un año archivado con ?anio_lectivo_id=N (por defecto, el activo).
 * Los estudiantes solo ven las del año activo.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireAuth();
$db   = getDB();
$anio = $user['rol'] === 'estudiante' ? activeAnioLectivo() : requestedAnioLectivo();
$anioId = $anio ? $anio['id'] : 0;

switch ($user['rol']) {
    case 'admin':
        $stmt = $db->prepare('SELECT a.*, u.nombre AS docente_nombre, u.apellido AS docente_apellido,
            (SELECT COUNT(*) FROM submissions s WHERE s.activity_id = a.id) AS total_entregas,
            (SELECT COUNT(*) FROM submissions s WHERE s.activity_id = a.id AND s.estado = "calificada") AS total_calificadas
            FROM activities a JOIN users u ON a.docente_id = u.id
            WHERE a.anio_lectivo_id = :anio ORDER BY a.created_at DESC');
        $stmt->execute([':anio' => $anioId]);
        break;
    
    case 'docente':
        $stmt = $db->prepare('SELECT a.*,
            (SELECT COUNT(*) FROM submissions s WHERE s.activity_id = a.id) AS total_entregas,
            (SELECT COUNT(*) FROM submissions s WHERE s.activity_id = a.id AND s.estado = "calificada") AS total_calificadas
            FROM activities a WHERE a.docente_id = :uid AND a.anio_lectivo_id = :anio ORDER BY a.created_at DESC');
        $stmt->execute([':uid' => $user['id'], ':anio' => $anioId]);
        break;
    
    case 'estudiante':
        $stmt = $db->prepare('SELECT a.*, u.nombre AS docente_nombre, u.apellido AS docente_apellido,
            s.id AS submission_id, s.id AS mi_entrega_id, s.respuesta_texto AS mi_contenido, s.archivo_url AS mi_archivo_url,
            s.estado AS mi_estado, s.fecha_entrega,
            g.nota, g.nota AS mi_calificacion, g.retroalimentacion, g.retroalimentacion AS mi_retroalimentacion
            FROM activities a
            JOIN users u ON a.docente_id = u.id
            LEFT JOIN submissions s ON s.activity_id = a.id AND s.estudiante_id = :uid
            LEFT JOIN grades g ON g.submission_id = s.id
            WHERE a.activa = TRUE AND a.anio_lectivo_id = :anio
              AND EXISTS (SELECT 1 FROM activity_paralelos ap
                          JOIN users me ON me.paralelo_id = ap.paralelo_id
                          WHERE ap.activity_id = a.id AND me.id = :uid2)
            ORDER BY a.fecha_limite ASC');
        $stmt->execute([':uid' => $user['id'], ':uid2' => $user['id'], ':anio' => $anioId]);
        break;
}

$activities = $stmt->fetchAll();

// Paralelos de cada actividad: [{id, nombre}, ...]
$ids = array_column($activities, 'id');
$byActivity = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $q = $db->prepare("SELECT ap.activity_id, p.id, p.nombre FROM activity_paralelos ap
                       JOIN paralelos p ON p.id = ap.paralelo_id
                       WHERE ap.activity_id IN ($in) ORDER BY p.nombre");
    $q->execute($ids);
    foreach ($q->fetchAll() as $r) {
        $byActivity[$r['activity_id']][] = ['id' => (int) $r['id'], 'nombre' => $r['nombre']];
    }
}
foreach ($activities as &$a) {
    $a['paralelos'] = $byActivity[$a['id']] ?? [];
}
unset($a);

$response = [
    'success'      => true,
    'anio_lectivo' => $anio,
    'editable'     => $anio !== null && $anio['estado'] === 'activo',
];
if ($user['rol'] === 'estudiante') {
    $response += userParaleloInfo($user);   // para avisar si aún no tiene paralelo
}

jsonResponse($response + [
    'activities' => $activities,
    'total'      => count($activities)
]);
