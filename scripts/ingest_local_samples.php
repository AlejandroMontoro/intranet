<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/DocumentosModel.php';
require_once __DIR__ . '/../models/DocumentosVinculacionModel.php';

$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexión BD\n"; exit(1); }
$docsModel = new DocumentosModel($conn);
$vincModel = new DocumentosVinculacionModel($conn);

function getIdByName($conn, $table, $idCol, $nameCol, $name) {
    $stmt = mysqli_prepare($conn, "SELECT $idCol AS id FROM $table WHERE LOWER($nameCol)=LOWER(?) LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ? intval($row['id']) : null;
}

function ensureDir($path) { if (!is_dir($path)) { @mkdir($path, 0755, true); } }

$baseDir = STORAGE_PATH . '/samples';
if (!is_dir($baseDir)) { echo "No existe: $baseDir\n"; exit(1); }

$estadoActivoId = $docsModel->obtenerEstadoIdPorNombre('Activo');
if (!$estadoActivoId) { echo "ERROR: estado 'Activo' no encontrado\n"; exit(1); }

// Catálogos
$tipos = [];
foreach (["Aviso","Circular","Política","Procedimiento","Formato"] as $n) { $id = getIdByName($conn, 'documentos_tipo', 'id_tipo', 'nombre', $n); if ($id) { $tipos[$n] = $id; } }
$presentaciones = [];
foreach (["Banner","Carrusel"] as $n) { $id = getIdByName($conn, 'documentos_presentacion_tipo', 'id_presentacion', 'nombre', $n); if ($id) { $presentaciones[$n] = $id; } }
$carpetas = [];
foreach (["General","Recursos Humanos","Seguridad","Sistemas","Administración","Operaciones"] as $n) { $id = getIdByName($conn, 'documentos_carpetas', 'id_carpeta', 'nombre', $n); if ($id) { $carpetas[$n] = $id; } }

$yyyy = date('Y');
$mm = date('m');
$userIdAlta = 1;

$files = array_values(array_filter(scandir($baseDir), function($f){ return $f !== '.' && $f !== '..'; }));
$created = 0; $errors = 0; $report = [];

$tipoKeys = array_keys($tipos);
$carpKeys = array_keys($carpetas);
$presBannerId = $presentaciones['Banner'] ?? null;
$presCarruselId = $presentaciones['Carrusel'] ?? null;

foreach ($files as $i => $fname) {
    $abs = $baseDir . '/' . $fname;
    if (!is_file($abs)) { continue; }
    $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
    $tn = $tipoKeys[$i % count($tipoKeys)]; $tid = $tipos[$tn];
    $cn = $carpKeys[$i % count($carpKeys)]; $cid = $carpetas[$cn];
    $presId = in_array($ext, ['jpg','jpeg','png','gif']) ? ($presBannerId ?: $presCarruselId) : ($presCarruselId ?: $presBannerId);

    // Copiar a temporal bajo tipo
    $baseTempDir = STORAGE_DOCUMENTOS_PATH . "/$yyyy/$mm/$tid/_tmp";
    ensureDir($baseTempDir);
    $tempAbs = $baseTempDir . '/' . $fname;
    if (!@copy($abs, $tempAbs)) { $errors++; $report[] = "$fname: fallo copy"; continue; }
    $tempRel = "storage/documentos/$yyyy/$mm/$tid/_tmp/$fname";

    $data = [
        'nombre_original' => $fname,
        'nombre_fisico' => $fname,
        'descripcion' => "Muestra local $ext ($tn/$cn)",
        'version' => '1.0',
        'fecha_vigencia' => date('Y-m-d', strtotime('+180 days')),
        'ruta_fisica' => $tempRel,
        'id_usuario_alta' => $userIdAlta,
        'permisos' => null,
        'id_tipo' => $tid,
        'id_estado' => $estadoActivoId
    ];
    $res = $docsModel->crearDocumento($data);
    if (!$res || empty($res['id'])) { $errors++; $report[] = "$fname: fallo crearDocumento"; @unlink($tempAbs); continue; }
    $docId = intval($res['id']);

    // Mover a final
    $finalDir = STORAGE_DOCUMENTOS_PATH . "/$yyyy/$mm/$tid/$docId";
    ensureDir($finalDir);
    $finalAbs = $finalDir . '/' . $fname;
    @rename($tempAbs, $finalAbs);
    $finalRel = "storage/documentos/$yyyy/$mm/$tid/$docId/$fname";
    $docsModel->actualizarRutaPostCreacion($docId, $finalRel);

    // Vincular
    try { $vincModel->crear($docId, $cid, $presId, 1, json_encode([]), 1); } catch (Exception $e) {}

    $created++; $report[] = "$fname: doc_id=$docId tipo=$tn carp=$cn pres_id=" . intval($presId);
}

echo "Creados: $created, Errores: $errors\n";
foreach ($report as $r) { echo $r . "\n"; }
exit(0);

