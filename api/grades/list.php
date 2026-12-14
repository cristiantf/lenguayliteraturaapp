<?php
/**
 * Endpoint: GET /api/grades/list.php
 * Lista entregas para ser calificadas por el Docente (o Administrador).
 * Puede filtrarse por ?actividad_id=X, ?paralelo_id=Y y ?anio_lectivo_id=Z (por defecto, el año activo).
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireRole(['docente', 'admin']);
$db = getDB();

$actividadId = isset($_GET['actividad_id']) ? (int)$_GET['actividad_id'] : 0;
$anio = requestedAnioLectivo();
// Las entregas de una actividad concreta se muestran en el año de esa actividad
if ($actividadId > 0 && empty($_GET['anio_lectivo_id'])) {
    $stmt = $db->prepare('SELECT anio_lectivo_id FROM activities WHERE id = :id');
    $stmt->execute([':id' => $actividadId]);
    $anioAct = $stmt->fetchColumn();
    if ($anioAct) $anio = anioLectivoById((int) $anioAct);
}
// Paralelo del estudiante en ese año: el actual si el año está activo; el del historial si está archivado
$paraleloCol = ($anio && $anio['estado'] !== 'activo') ? 'h.paralelo_id' : 'u.paralelo_id';

$query = "
    SELECT 
        s.id,
        s.activity_id,
        s.estudiante_id,
        s.respuesta_texto AS contenido,
        s.archivo_url,
        s.fecha_entrega AS entregado_en,
        s.estado,
        g.id AS calificacion_id,
        g.nota AS calificacion,
        g.retroalimentacion,
        g.fecha_calificacion AS calificado_en,
        u.nombre AS estudiante_nombre,
        u.apellido AS estudiante_apellido,
        u.email AS estudiante_email,
        p.id AS paralelo_id,
        p.nombre AS paralelo_nombre,
        a.anio_lectivo_id,
        a.titulo AS actividad_titulo,
        a.tipo AS actividad_tipo,
        a.nota_maxima
    FROM submissions s
    INNER JOIN users u ON u.id = s.estudiante_id
    INNER JOIN activities a ON a.id = s.activity_id
    LEFT JOIN grades g ON g.submission_id = s.id
    LEFT JOIN historial_paralelos h ON h.estudiante_id = u.id AND h.anio_lectivo_id = a.anio_lectivo_id
    LEFT JOIN paralelos p ON p.id = $paraleloCol
";

$params = [$anio ? $anio['id'] : 0];
$conditions = ["a.anio_lectivo_id = ?"];

if ($user['rol'] === 'docente') {
    $conditions[] = "a.docente_id = ?";
    $params[] = $user['id'];
}

$paraleloId = isset($_GET['paralelo_id']) ? (int) $_GET['paralelo_id'] : 0;
if ($paraleloId > 0) {
    $conditions[] = "p.id = ?";
    $params[] = $paraleloId;
}

if ($actividadId > 0) {
    $conditions[] = "s.activity_id = ?";
    $params[] = $actividadId;
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY s.fecha_entrega DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'anio_lectivo' => $anio,
    'editable' => $anio !== null && $anio['estado'] === 'activo',
    'submissions' => $submissions
]);
