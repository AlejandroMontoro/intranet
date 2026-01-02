<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/DocumentosModel.php';
require_once __DIR__ . '/../models/DocumentosVinculacionModel.php';

$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexión BD\n"; exit(1); }
$docsModel = new DocumentosModel($conn);
$vincModel = new DocumentosVinculacionModel($conn);

$yyyy = date('Y');
$mm = date('m');
$userIdAlta = 1;

function getIdByName($conn, $table, $idCol, $nameCol, $name) {
    $stmt = mysqli_prepare($conn, "SELECT $idCol AS id FROM $table WHERE LOWER($nameCol)=LOWER(?) LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ? intval($row['id']) : null;
}

// Catálogos objetivo (los sembrados previamente)
$tiposNames = ["Aviso","Circular","Política","Procedimiento","Formato"];
$presentacionesNames = ["Banner","Carrusel"];
$carpetasNames = ["General","Recursos Humanos","Seguridad","Sistemas","Administración","Operaciones"];

$tipos = [];
foreach ($tiposNames as $n) { $id = getIdByName($conn, 'documentos_tipo', 'id_tipo', 'nombre', $n); if ($id) { $tipos[$n] = $id; } }
$presentaciones = [];
foreach ($presentacionesNames as $n) { $id = getIdByName($conn, 'documentos_presentacion_tipo', 'id_presentacion', 'nombre', $n); if ($id) { $presentaciones[$n] = $id; } }
$carpetas = [];
foreach ($carpetasNames as $n) { $id = getIdByName($conn, 'documentos_carpetas', 'id_carpeta', 'nombre', $n); if ($id) { $carpetas[$n] = $id; } }

$estadoActivoId = $docsModel->obtenerEstadoIdPorNombre('Activo');
if (!$estadoActivoId) { echo "ERROR: estado 'Activo' no encontrado\n"; exit(1); }

$countsTipo = [];
$countsPres = [];
$countsCarp = [];
foreach ($tipos as $tn => $tid) { $countsTipo[$tn] = 0; }
foreach ($presentaciones as $pn => $pid) { $countsPres[$pn] = 0; }
foreach ($carpetas as $sn => $sid) { $countsCarp[$sn] = 0; }

$createdDocs = [];

function ensureDir($path) { if (!is_dir($path)) { @mkdir($path, 0755, true); } }

function createDoc($docsModel, $vincModel, $tid, $tn, $presentaciones, $carpetas, $estadoActivoId, $userIdAlta, $yyyy, $mm, &$countsPres, &$countsCarp) {
    $baseTempDir = STORAGE_DOCUMENTOS_PATH . "/$yyyy/$mm/$tid/_tmp";
    ensureDir($baseTempDir);
    $idx = mt_rand(1000, 9999);
    $filename = preg_replace('/[^a-zA-Z0-9_\-]/','_', $tn) . "_" . date('YmdHis') . "_" . $idx . ".txt";
    $tempAbs = $baseTempDir . "/" . $filename;
    $content = "Documento demo - Tipo: $tn\n";
    file_put_contents($tempAbs, $content);
    $tempRel = "storage/documentos/$yyyy/$mm/$tid/_tmp/$filename";

    $data = [
        'nombre_original' => $filename,
        'nombre_fisico' => $filename,
        'descripcion' => "Documento de prueba $tn",
        'version' => '1.0',
        'fecha_vigencia' => date('Y-m-d', strtotime('+90 days')),
        'ruta_fisica' => $tempRel,
        'id_usuario_alta' => $userIdAlta,
        'permisos' => null,
        'id_tipo' => $tid,
        'id_estado' => $estadoActivoId
    ];
    $res = $docsModel->crearDocumento($data);
    if (!$res || empty($res['id'])) { echo "ERROR: crearDocumento fallo para $tn\n"; return null; }
    $docId = intval($res['id']);

    $finalDir = STORAGE_DOCUMENTOS_PATH . "/$yyyy/$mm/$tid/$docId";
    ensureDir($finalDir);
    $finalAbs = $finalDir . "/" . $filename;
    @rename($tempAbs, $finalAbs);
    $finalRel = "storage/documentos/$yyyy/$mm/$tid/$docId/$filename";
    $docsModel->actualizarRutaPostCreacion($docId, $finalRel);

    // Vinculación: asignar presentación y carpeta en round-robin
    $presKeys = array_keys($presentaciones);
    $carpKeys = array_keys($carpetas);
    $presKey = $presKeys[$docId % count($presKeys)];
    $carpKey = $carpKeys[$docId % count($carpKeys)];
    $idPres = $presentaciones[$presKey];
    $idCarp = $carpetas[$carpKey];
    $orden = 1;
    $visible = json_encode([]);
    try {
        $vincModel->crear($docId, $idCarp, $idPres, $orden, $visible, 1);
        $countsPres[$presKey] = ($countsPres[$presKey] ?? 0) + 1;
        $countsCarp[$carpKey] = ($countsCarp[$carpKey] ?? 0) + 1;
    } catch (Exception $e) { echo "WARN: vinculación fallo doc=$docId: " . $e->getMessage() . "\n"; }

    return $docId;
}

// 1) 10 documentos por cada Tipo
foreach ($tipos as $tn => $tid) {
    for ($i=1; $i<=10; $i++) {
        $docId = createDoc($docsModel, $vincModel, $tid, $tn, $presentaciones, $carpetas, $estadoActivoId, $userIdAlta, $yyyy, $mm, $countsPres, $countsCarp);
        if ($docId) {
            $countsTipo[$tn]++;
            $createdDocs[] = $docId;
        }
    }
}

// 2) Asegurar al menos 10 por Presentación (vinculaciones activas)
foreach ($presentaciones as $pn => $pid) {
    $actual = $countsPres[$pn] ?? 0;
    while ($actual < 10) {
        // crear documento adicional y vincular a esta presentación
        $tn0 = array_keys($tipos)[0]; $tid0 = $tipos[$tn0];
        $docId = createDoc($docsModel, $vincModel, $tid0, $tn0, $presentaciones, $carpetas, $estadoActivoId, $userIdAlta, $yyyy, $mm, $countsPres, $countsCarp);
        if ($docId) {
            // actualizar vinculación a la presentación requerida (añadir otra vinculación apuntando a $pid)
            try {
                $carpAny = array_values($carpetas)[0];
                $vincModel->crear($docId, $carpAny, $pid, 2, json_encode([]), 1);
                $actual++;
                $countsPres[$pn] = $actual;
            } catch (Exception $e) { echo "WARN: vinculación extra fallo doc=$docId: " . $e->getMessage() . "\n"; }
            $createdDocs[] = $docId;
        } else { break; }
    }
}

// 4) Asegurar al menos 10 por Carpeta
foreach ($carpetas as $sn => $sid) {
    $actual = $countsCarp[$sn] ?? 0;
    while ($actual < 10) {
        $tn0 = array_keys($tipos)[0]; $tid0 = $tipos[$tn0];
        $docId = createDoc($docsModel, $vincModel, $tid0, $tn0, $presentaciones, $carpetas, $estadoActivoId, $userIdAlta, $yyyy, $mm, $countsPres, $countsCarp);
        if ($docId) {
            // añadir vinculación específica a la carpeta actual con presentación por defecto (primera)
            try {
                $pid0 = array_values($presentaciones)[0];
                $vincModel->crear($docId, $sid, $pid0, 3, json_encode([]), 1);
                $actual++;
                $countsCarp[$sn] = $actual;
            } catch (Exception $e) { echo "WARN: vinculación carpeta fallo doc=$docId: " . $e->getMessage() . "\n"; }
            $createdDocs[] = $docId;
        } else { break; }
    }
}

// Resumen
echo "Resumen de creación:\n";
foreach ($countsTipo as $k=>$v) { echo "Tipo $k: $v documentos\n"; }
foreach ($countsPres as $k=>$v) { echo "Presentación $k: $v vinculaciones\n"; }
foreach ($countsCarp as $k=>$v) { echo "Carpeta $k: $v vinculaciones\n"; }
echo "Total documentos creados: " . count($createdDocs) . "\n";
exit(0);

