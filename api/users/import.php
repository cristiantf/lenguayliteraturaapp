<?php
/**
 * Endpoint: POST /api/users/import.php
 * Carga masiva de estudiantes desde la plantilla de Excel. Solo Admin.
 *
 * Cuerpo:
 * {
 *   "estudiantes": [{"fila": 2, "nombre": "Ana", "apellido": "Pérez", "email": "ana@x.ec",
 *                    "password": "", "paralelo": "9no A"}, ...],
 *   "paralelo_id_defecto": 1,        // para las filas sin paralelo (opcional)
 *   "actualizar_existentes": true,   // si el correo ya es de un estudiante: asignarle el paralelo y reactivarlo
 *   "dry_run": true                  // true = solo validar (vista previa), sin guardar nada
 * }
 *
 * Cada fila devuelve un estado: nuevo | existente | omitido | error.
 * Se importan las filas válidas; las que tienen error se informan y no se guardan.
 * Si una fila no trae contraseña se genera una, que solo se devuelve en esta respuesta.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

requireRole('admin');
$data   = getJsonBody();
$filas  = $data['estudiantes'] ?? null;
$dryRun = !empty($data['dry_run']);
$actualizar = !empty($data['actualizar_existentes']);

const MAX_FILAS = 500;

if (!is_array($filas) || !$filas) {
    jsonResponse(['success' => false, 'error' => 'El archivo no tiene estudiantes. Llena la hoja "Estudiantes" desde la fila 2.'], 400);
}
if (count($filas) > MAX_FILAS) {
    jsonResponse(['success' => false, 'error' => 'Se pueden importar hasta ' . MAX_FILAS . ' estudiantes por archivo. Divide la lista en varios archivos.'], 400);
}

$db   = getDB();
$anio = activeAnioLectivo();

// Paralelos del año activo por nombre normalizado
function claveParalelo(string $s): string {
    return mb_strtolower(preg_replace('/\s+/', ' ', trim($s)));
}
$paralelos = [];
if ($anio) {
    $stmt = $db->prepare('SELECT id, nombre FROM paralelos WHERE anio_lectivo_id = :a');
    $stmt->execute([':a' => $anio['id']]);
    foreach ($stmt->fetchAll() as $p) {
        $paralelos[claveParalelo($p['nombre'])] = ['id' => (int) $p['id'], 'nombre' => $p['nombre']];
    }
}
$porId = array_column($paralelos, null, 'id');

$defecto = null;
if (!empty($data['paralelo_id_defecto'])) {
    $defecto = $porId[(int) $data['paralelo_id_defecto']] ?? null;
    if (!$defecto) {
        jsonResponse(['success' => false, 'error' => 'El paralelo por defecto no pertenece al año lectivo activo.'], 400);
    }
}

// Usuarios existentes con los correos del archivo
$texto = fn($v) => is_scalar($v) ? trim(preg_replace('/\s+/u', ' ', (string) $v)) : '';
$emails = [];
foreach ($filas as $f) {
    $e = mb_strtolower($texto($f['email'] ?? ''));
    if ($e !== '') $emails[$e] = true;
}
$existentes = [];
if ($emails) {
    $lista = array_keys($emails);
    $in = implode(',', array_fill(0, count($lista), '?'));
    $stmt = $db->prepare("SELECT id, email, nombre, apellido, rol, activo, paralelo_id FROM users WHERE LOWER(email) IN ($in)");
    $stmt->execute($lista);
    foreach ($stmt->fetchAll() as $u) $existentes[mb_strtolower($u['email'])] = $u;
}

/** Contraseña temporal legible (sin caracteres que se confunden: 0/O, 1/l/I). */
function generarPassword(): string {
    $letras = 'abcdefghjkmnpqrstuvwxyz';
    $mayus  = 'ABCDEFGHJKMNPQRSTUVWXYZ';
    $nums   = '23456789';
    $p = $mayus[random_int(0, strlen($mayus) - 1)];
    for ($i = 0; $i < 5; $i++) $p .= $letras[random_int(0, strlen($letras) - 1)];
    for ($i = 0; $i < 3; $i++) $p .= $nums[random_int(0, strlen($nums) - 1)];
    return $p;
}

// ── Validar cada fila ────────────────────────────────────────────────────
$resultados = [];
$vistos = [];
foreach (array_values($filas) as $i => $f) {
    $fila     = (int) ($f['fila'] ?? ($i + 2));
    $nombre   = $texto($f['nombre'] ?? '');
    $apellido = $texto($f['apellido'] ?? '');
    $email    = mb_strtolower($texto($f['email'] ?? ''));
    $password = is_scalar($f['password'] ?? null) ? trim((string) $f['password']) : '';
    $parTexto = $texto($f['paralelo'] ?? '');

    $r = ['fila' => $fila, 'nombre' => $nombre, 'apellido' => $apellido, 'email' => $email,
          'paralelo' => null, 'estado' => 'nuevo', 'errores' => [], 'avisos' => []];

    if ($nombre === '')   $r['errores'][] = 'Falta el nombre.';
    if ($apellido === '') $r['errores'][] = 'Falta el apellido.';
    if (mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100) $r['errores'][] = 'Nombre o apellido demasiado largo (máximo 100).';
    if ($email === '') {
        $r['errores'][] = 'Falta el correo.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $r['errores'][] = "El correo \"{$email}\" no es válido.";
    } elseif (isset($vistos[$email])) {
        $r['errores'][] = "Correo repetido en el archivo (ya está en la fila {$vistos[$email]}).";
    } else {
        $vistos[$email] = $fila;
    }
    if ($password !== '' && strlen($password) < 6) {
        $r['errores'][] = 'La contraseña debe tener al menos 6 caracteres (o déjala vacía para generar una).';
    }

    // Paralelo: el de la fila o, si está vacío, el elegido por defecto
    if ($parTexto !== '') {
        $p = $paralelos[claveParalelo($parTexto)] ?? null;
        if ($p) {
            $r['paralelo'] = $p;
        } else {
            $r['errores'][] = $anio
                ? "El paralelo \"{$parTexto}\" no existe en el año lectivo {$anio['nombre']}."
                : 'No hay un año lectivo activo para asignar paralelos.';
        }
    } elseif ($defecto) {
        $r['paralelo'] = $defecto;
    } else {
        $r['avisos'][] = 'Sin paralelo: no verá actividades hasta que se le asigne uno.';
    }

    // ¿Ya existe ese correo?
    $existente = $existentes[$email] ?? null;
    if ($existente && !$r['errores']) {
        if ($existente['rol'] !== 'estudiante') {
            $r['errores'][] = "El correo ya pertenece a un usuario con rol {$existente['rol']}.";
        } elseif ($actualizar) {
            $r['estado'] = 'existente';
            $r['id'] = (int) $existente['id'];
            $r['avisos'][] = 'Ya existe: se le asignará el paralelo' . ($existente['activo'] ? '' : ' y se reactivará su cuenta') . '; su nombre y contraseña no cambian.';
        } else {
            $r['estado'] = 'omitido';
            $r['avisos'][] = 'Ya existe un estudiante con este correo: se omite.';
        }
    }

    if ($r['errores']) $r['estado'] = 'error';
    $r['_password'] = $password;
    $resultados[] = $r;
}

$conteo = ['nuevo' => 0, 'existente' => 0, 'omitido' => 0, 'error' => 0];
foreach ($resultados as $r) $conteo[$r['estado']]++;

$limpiar = function (array $rs): array {
    return array_map(function ($r) { unset($r['_password']); return $r; }, $rs);
};

if ($dryRun) {
    jsonResponse([
        'success'      => true,
        'dry_run'      => true,
        'anio_lectivo' => $anio,
        'conteo'       => $conteo,
        'filas'        => $limpiar($resultados),
    ]);
}

if ($conteo['nuevo'] + $conteo['existente'] === 0) {
    jsonResponse(['success' => false, 'error' => 'No hay filas válidas para importar. Corrige los errores del archivo.',
                  'conteo' => $conteo, 'filas' => $limpiar($resultados)], 400);
}

// ── Guardar ──────────────────────────────────────────────────────────────
@set_time_limit(300);   // el hash de muchas contraseñas toma tiempo
$credenciales = [];
try {
    $db->beginTransaction();
    $ins = $db->prepare('INSERT INTO users (nombre, apellido, email, password_hash, rol, paralelo_id, activo)
                         VALUES (:n, :a, :e, :h, \'estudiante\', :p, TRUE)');
    $upd = $db->prepare('UPDATE users SET paralelo_id = COALESCE(:p, paralelo_id), activo = TRUE WHERE id = :id');

    foreach ($resultados as &$r) {
        $pid = $r['paralelo']['id'] ?? null;
        if ($r['estado'] === 'nuevo') {
            $generada = $r['_password'] === '';
            $password = $generada ? generarPassword() : $r['_password'];
            $ins->execute([':n' => $r['nombre'], ':a' => $r['apellido'], ':e' => $r['email'],
                           ':h' => password_hash($password, PASSWORD_DEFAULT), ':p' => $pid]);
            $r['id'] = (int) $db->lastInsertId();
            $credenciales[] = [
                'nombre'   => $r['nombre'],
                'apellido' => $r['apellido'],
                'email'    => $r['email'],
                'password' => $generada ? $password : '(la del archivo)',
                'paralelo' => $r['paralelo']['nombre'] ?? '',
            ];
        } elseif ($r['estado'] === 'existente') {
            $upd->execute([':p' => $pid, ':id' => $r['id']]);
        }
    }
    unset($r);
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Importar estudiantes: ' . $e->getMessage());
    jsonResponse(['success' => false, 'error' => 'No se pudo completar la importación. No se guardó ningún estudiante.'], 500);
}

auditLog('import_students', 'users', null, null, ['creados' => $conteo['nuevo'], 'actualizados' => $conteo['existente'],
         'omitidos' => $conteo['omitido'], 'errores' => $conteo['error']]);

$partes = [];
if ($conteo['nuevo'])     $partes[] = "{$conteo['nuevo']} estudiante(s) creado(s)";
if ($conteo['existente']) $partes[] = "{$conteo['existente']} actualizado(s)";
if ($conteo['omitido'])   $partes[] = "{$conteo['omitido']} omitido(s)";
if ($conteo['error'])     $partes[] = "{$conteo['error']} con errores sin importar";

jsonResponse([
    'success'      => true,
    'message'      => implode(', ', $partes) . '.',
    'conteo'       => $conteo,
    'filas'        => $limpiar($resultados),
    'credenciales' => $credenciales,
]);
