<?php
/**
 * Endpoint: POST /api/anios/nuevo.php
 * Inicia un año lectivo nuevo. Solo Admin.
 *
 * Si hay un año activo, lo ARCHIVA (queda en solo lectura con sus paralelos,
 * actividades, entregas y notas), guarda en el historial el paralelo de cada
 * estudiante y deja a todos los estudiantes sin paralelo para el año nuevo.
 *
 * Cuerpo:
 * {
 *   "nombre": "2027-2028", "regimen": "sierra"|"costa",
 *   "fecha_inicio": "2027-09-01", "fecha_fin": "2028-06-30",
 *   "paralelos": [{"nombre": "9no A", "descripcion": "Matutina"}, ...],
 *   "mantener_docentes": true,       // mismos docentes en los paralelos con el mismo nombre
 *   "copiar_actividades": true,      // copia las actividades como borradores (desactivadas)
 *   "desactivar_estudiantes": false  // desactiva las cuentas de los estudiantes del año que termina
 * }
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

requireRole('admin');
$data = getJsonBody();
$anio = validateAnioData($data);

// Paralelos del año nuevo: nombres limpios, sin repetir (sin distinguir mayúsculas)
$paralelos = [];
foreach ((array) ($data['paralelos'] ?? []) as $p) {
    $nombre = is_array($p) && is_string($p['nombre'] ?? null) ? preg_replace('/\s+/', ' ', trim($p['nombre'])) : '';
    if ($nombre === '') continue;
    if (mb_strlen($nombre) > 50) {
        jsonResponse(['success' => false, 'error' => "El nombre de paralelo \"{$nombre}\" supera los 50 caracteres."], 400);
    }
    $key = mb_strtolower($nombre);
    if (isset($paralelos[$key])) {
        jsonResponse(['success' => false, 'error' => "El paralelo \"{$nombre}\" está repetido."], 400);
    }
    $desc = is_string($p['descripcion'] ?? null) ? mb_substr(trim($p['descripcion']), 0, 255) : '';
    $paralelos[$key] = ['nombre' => $nombre, 'descripcion' => $desc];
}
if (!$paralelos) {
    jsonResponse(['success' => false, 'error' => 'Agrega al menos un paralelo para el año nuevo.'], 400);
}

$mantenerDocentes      = !empty($data['mantener_docentes']);
$copiarActividades     = !empty($data['copiar_actividades']);
$desactivarEstudiantes = !empty($data['desactivar_estudiantes']);

$db  = getDB();
$old = activeAnioLectivo();
if ($old && $anio['fecha_inicio'] <= $old['fecha_inicio']) {
    jsonResponse(['success' => false, 'error' => "El año nuevo debe empezar después que el actual ({$old['nombre']} empezó el " . date('d/m/Y', strtotime($old['fecha_inicio'])) . ').'], 400);
}

$resumen = ['estudiantes_archivados' => 0, 'estudiantes_desactivados' => 0, 'docentes_mantenidos' => 0,
            'actividades_copiadas' => 0, 'actividades_sin_paralelo' => 0];

try {
    $db->beginTransaction();

    // 1. Archivar el año actual
    if ($old) {
        $db->prepare(
            "INSERT INTO historial_paralelos (anio_lectivo_id, estudiante_id, paralelo_id)
             SELECT p.anio_lectivo_id, u.id, u.paralelo_id
             FROM users u JOIN paralelos p ON p.id = u.paralelo_id
             WHERE u.rol = 'estudiante' AND p.anio_lectivo_id = :a"
        )->execute([':a' => $old['id']]);

        $stmt = $db->prepare('SELECT estudiante_id FROM historial_paralelos WHERE anio_lectivo_id = :a');
        $stmt->execute([':a' => $old['id']]);
        $estudiantes = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $resumen['estudiantes_archivados'] = count($estudiantes);

        if ($estudiantes) {
            $in = implode(',', $estudiantes);   // enteros de la propia BD
            $db->exec("UPDATE users SET paralelo_id = NULL WHERE id IN ($in)");
            if ($desactivarEstudiantes) {
                $resumen['estudiantes_desactivados'] = $db->exec("UPDATE users SET activo = FALSE WHERE id IN ($in) AND activo = TRUE");
            }
        }

        $db->prepare("UPDATE anios_lectivos SET estado = 'archivado', archivado_en = NOW() WHERE id = :a")
           ->execute([':a' => $old['id']]);
    }

    // 2. Crear el año nuevo y sus paralelos
    $db->prepare("INSERT INTO anios_lectivos (nombre, regimen, fecha_inicio, fecha_fin, estado)
                  VALUES (:n, :r, :i, :f, 'activo')")
       ->execute([':n' => $anio['nombre'], ':r' => $anio['regimen'], ':i' => $anio['fecha_inicio'], ':f' => $anio['fecha_fin']]);
    $newAnioId = (int) $db->lastInsertId();

    $insParalelo = $db->prepare('INSERT INTO paralelos (anio_lectivo_id, nombre, descripcion) VALUES (:a, :n, :d)');
    $nuevoPorNombre = [];   // nombre en minúsculas => id del paralelo nuevo
    foreach ($paralelos as $key => $p) {
        $insParalelo->execute([':a' => $newAnioId, ':n' => $p['nombre'], ':d' => $p['descripcion'] ?: null]);
        $nuevoPorNombre[$key] = (int) $db->lastInsertId();
    }

    // Paralelos del año anterior: id => id del paralelo nuevo con el mismo nombre (o null)
    $mapa = [];
    if ($old) {
        $stmt = $db->prepare('SELECT id, nombre FROM paralelos WHERE anio_lectivo_id = :a');
        $stmt->execute([':a' => $old['id']]);
        foreach ($stmt->fetchAll() as $p) {
            $mapa[(int) $p['id']] = $nuevoPorNombre[mb_strtolower($p['nombre'])] ?? null;
        }
    }

    // 3. Mantener a los docentes en los paralelos con el mismo nombre
    if ($old && $mantenerDocentes) {
        $stmt = $db->prepare('SELECT dp.docente_id, dp.paralelo_id FROM docente_paralelos dp
                              JOIN paralelos p ON p.id = dp.paralelo_id
                              JOIN users u ON u.id = dp.docente_id
                              WHERE p.anio_lectivo_id = :a AND u.rol = \'docente\' AND u.activo = TRUE');
        $stmt->execute([':a' => $old['id']]);
        $ins = $db->prepare('INSERT IGNORE INTO docente_paralelos (docente_id, paralelo_id) VALUES (:d, :p)');
        $docentes = [];
        foreach ($stmt->fetchAll() as $r) {
            $nuevo = $mapa[(int) $r['paralelo_id']] ?? null;
            if ($nuevo) {
                $ins->execute([':d' => $r['docente_id'], ':p' => $nuevo]);
                $docentes[$r['docente_id']] = true;
            }
        }
        $resumen['docentes_mantenidos'] = count($docentes);
    }

    // 4. Copiar actividades como borradores, con las fechas trasladadas al año nuevo
    if ($old && $copiarActividades) {
        $desfase = (int) round((strtotime($anio['fecha_inicio']) - strtotime($old['fecha_inicio'])) / 86400);

        $acts = $db->prepare('SELECT * FROM activities WHERE anio_lectivo_id = :a ORDER BY id');
        $acts->execute([':a' => $old['id']]);
        $insAct = $db->prepare(
            "INSERT INTO activities (docente_id, anio_lectivo_id, titulo, descripcion, tipo, fecha_inicio, fecha_limite, nota_maxima, activa)
             VALUES (:d, :a, :t, :desc, :tipo,
                     DATE_ADD(:fi, INTERVAL :off1 DAY), DATE_ADD(:fl, INTERVAL :off2 DAY), :nota, FALSE)"
        );
        $quiz  = $db->prepare('INSERT INTO quiz_templates (activity_id, preguntas) SELECT :nuevo, preguntas FROM quiz_templates WHERE activity_id = :viejo');
        $parAct = $db->prepare('SELECT paralelo_id FROM activity_paralelos WHERE activity_id = :id');
        $insAp  = $db->prepare('INSERT IGNORE INTO activity_paralelos (activity_id, paralelo_id) VALUES (:a, :p)');

        foreach ($acts->fetchAll() as $act) {
            $insAct->execute([
                ':d' => $act['docente_id'], ':a' => $newAnioId, ':t' => $act['titulo'], ':desc' => $act['descripcion'],
                ':tipo' => $act['tipo'], ':fi' => $act['fecha_inicio'], ':off1' => $desfase,
                ':fl' => $act['fecha_limite'], ':off2' => $desfase, ':nota' => $act['nota_maxima'],
            ]);
            $nuevaId = (int) $db->lastInsertId();
            $quiz->execute([':nuevo' => $nuevaId, ':viejo' => $act['id']]);

            $parAct->execute([':id' => $act['id']]);
            $asignada = false;
            foreach ($parAct->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                $nuevo = $mapa[(int) $pid] ?? null;
                if ($nuevo) {
                    $insAp->execute([':a' => $nuevaId, ':p' => $nuevo]);
                    $asignada = true;
                }
            }
            $resumen['actividades_copiadas']++;
            if (!$asignada) $resumen['actividades_sin_paralelo']++;
        }
    }

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Nuevo año lectivo: ' . $e->getMessage());
    jsonResponse(['success' => false, 'error' => 'No se pudo crear el año lectivo. No se cambió nada.'], 500);
}

auditLog('nuevo_anio_lectivo', 'anios_lectivos', $newAnioId,
    $old ? ['archivado' => $old['nombre']] : null,
    $anio + ['paralelos' => array_column($paralelos, 'nombre')] + $resumen);

$partes = ["Año lectivo {$anio['nombre']} iniciado con " . count($paralelos) . ' paralelo(s).'];
if ($old) {
    $partes[] = "{$old['nombre']} quedó archivado.";
    if ($resumen['estudiantes_archivados']) {
        $partes[] = $desactivarEstudiantes
            ? "{$resumen['estudiantes_desactivados']} cuenta(s) de estudiante desactivada(s)."
            : "Asigna los estudiantes a los paralelos nuevos.";
    }
    if ($copiarActividades) $partes[] = "{$resumen['actividades_copiadas']} actividad(es) copiada(s) como borrador.";
}

jsonResponse([
    'success'      => true,
    'message'      => implode(' ', $partes),
    'anio_lectivo' => anioLectivoById($newAnioId),
    'resumen'      => $resumen,
], 201);
