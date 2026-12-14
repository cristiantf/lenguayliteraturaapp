<?php
/**
 * Endpoint: POST /api/activities/create.php
 * Crea una actividad. Solo Docente.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = requireRole('docente');
$data = getJsonBody();
// El formulario del docente no pide fecha de inicio: si no llega, la actividad empieza ahora.
if (empty($data['fecha_inicio'])) {
    $data['fecha_inicio'] = date('Y-m-d H:i:s');
}
validateRequired($data, ['titulo', 'tipo', 'fecha_inicio', 'fecha_limite']);

$titulo       = trim($data['titulo']);
$descripcion  = trim($data['descripcion'] ?? '');
$tipo         = $data['tipo'];
$fechaInicio  = $data['fecha_inicio'];
$fechaLimite  = $data['fecha_limite'];
$notaMaxima   = floatval($data['nota_maxima'] ?? 10);
$activa       = !empty($data['activa']);

// Validaciones
if (!in_array($tipo, ['archivo', 'quiz', 'mixta'])) {
    jsonResponse(['success' => false, 'error' => 'Tipo de actividad inválido.'], 400);
}

if (strtotime($fechaLimite) <= strtotime($fechaInicio)) {
    jsonResponse(['success' => false, 'error' => 'La fecha límite debe ser posterior a la fecha de inicio.'], 400);
}

if ($notaMaxima <= 0 || $notaMaxima > 100) {
    jsonResponse(['success' => false, 'error' => 'La nota máxima debe estar entre 0.01 y 100.'], 400);
}

$anio      = requireActiveAnio();
$paralelos = validateActivityParalelos($data['paralelos'] ?? null, $user);

$db   = getDB();
$stmt = $db->prepare(
    'INSERT INTO activities (docente_id, anio_lectivo_id, titulo, descripcion, tipo, fecha_inicio, fecha_limite, nota_maxima, activa)
     VALUES (:docente, :anio, :titulo, :desc, :tipo, :inicio, :limite, :nota, :activa)'
);
$stmt->execute([
    ':docente' => $user['id'],
    ':anio'    => $anio['id'],
    ':titulo'  => $titulo,
    ':desc'    => $descripcion,
    ':tipo'    => $tipo,
    ':inicio'  => $fechaInicio,
    ':limite'  => $fechaLimite,
    ':nota'    => $notaMaxima,
    ':activa'  => $activa ? 1 : 0
]);

$activityId = (int) $db->lastInsertId();
setActivityParalelos($activityId, $paralelos);

// Si es tipo quiz o mixta y se envían preguntas, crear plantilla
if (($tipo === 'quiz' || $tipo === 'mixta') && !empty($data['preguntas'])) {
    $stmt = $db->prepare('INSERT INTO quiz_templates (activity_id, preguntas) VALUES (:aid, :preguntas)');
    $stmt->execute([
        ':aid'       => $activityId,
        ':preguntas' => json_encode($data['preguntas'], JSON_UNESCAPED_UNICODE)
    ]);
}

auditLog('create_activity', 'activities', $activityId, null, ['titulo' => $titulo, 'tipo' => $tipo, 'paralelos' => $paralelos]);

// Notificar a estudiantes si la actividad se crea activa
if ($activa) {
    notifyStudentsOfActivity(
        $activityId,
        'nueva_actividad',
        'Nueva actividad asignada',
        "El/la docente {$user['nombre']} {$user['apellido']} ha asignado la actividad \"{$titulo}\". Fecha límite: " . date('d/m/Y H:i', strtotime($fechaLimite)),
        'dashboard/estudiante/actividades.html'
    );
}

jsonResponse([
    'success'     => true,
    'message'     => "Actividad '{$titulo}' creada exitosamente.",
    'activity_id' => $activityId
], 201);
