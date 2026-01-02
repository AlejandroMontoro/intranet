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

function downloadFile($url, $dest) {
    $in = @fopen($url, 'rb');
    if (!$in) { return false; }
    $out = @fopen($dest, 'wb');
    if (!$out) { @fclose($in); return false; }
    $ok = stream_copy_to_stream($in, $out) > 0;
    @fclose($in); @fclose($out);
    return $ok;
}

$yyyy = date('Y');
$mm = date('m');
$userIdAlta = 1; // usuario sistema/admin
$estadoActivoId = $docsModel->obtenerEstadoIdPorNombre('Activo');
if (!$estadoActivoId) { echo "ERROR: estado 'Activo' no encontrado\n"; exit(1); }

// Catálogos de referencia
$tipos = [];
foreach (["Aviso","Circular","Política","Procedimiento","Formato"] as $n) {
    $id = getIdByName($conn, 'documentos_tipo', 'id_tipo', 'nombre', $n);
    if ($id) { $tipos[$n] = $id; }
}
$presentaciones = [];
foreach (["Banner","Carrusel"] as $n) {
    $id = getIdByName($conn, 'documentos_presentacion_tipo', 'id_presentacion', 'nombre', $n);
    if ($id) { $presentaciones[$n] = $id; }
}
$carpetas = [];
foreach (["General","Recursos Humanos","Seguridad","Sistemas","Administración","Operaciones"] as $n) {
    $id = getIdByName($conn, 'documentos_carpetas', 'id_carpeta', 'nombre', $n);
    if ($id) { $carpetas[$n] = $id; }
}

// Lista de archivos reales por tipo de extensión
$samples = [
    ['ext'=>'pdf',  'url'=>'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf'],
    ['ext'=>'doc',  'url'=>'https://file-examples.com/wp-content/uploads/2017/02/file-sample_100kB.doc'],
    ['ext'=>'docx', 'url'=>'https://file-examples.com/wp-content/uploads/2017/02/file-sample_100kB.docx'],
    ['ext'=>'xls',  'url'=>'https://file-examples.com/wp-content/uploads/2017/02/file_example_XLS_10.xls'],
    ['ext'=>'xlsx', 'url'=>'https://file-examples.com/wp-content/uploads/2017/02/file_example_XLSX_100.xlsx'],
    ['ext'=>'pptx', 'url'=>'https://file-examples.com/wp-content/uploads/2017/08/file_example_PPTX_500kB.pptx'],
    ['ext'=>'txt',  'url'=>'https://www.w3.org/TR/PNG/iso_8859-1.txt'],
    ['ext'=>'jpg',  'url'=>'https://via.placeholder.com/1200x600.jpg'],
    ['ext'=>'png',  'url'=>'https://via.placeholder.com/1200x600.png'],
];

// Distribución sobre tipos/presentaciones/carpetas
$tipoKeys = array_keys($tipos);
$presBannerId = $presentaciones['Banner'] ?? null;
$presCarruselId = $presentaciones['Carrusel'] ?? null;
$carpKeys = array_keys($carpetas);

$created = 0;
$errors = 0;
$report = [];

foreach ($samples as $i => $s) {
    $ext = $s['ext'];
    $url = $s['url'];
    // Seleccionar catálogo rotando
    $tn = $tipoKeys[$i % count($tipoKeys)];
    $tid = $tipos[$tn];
    $cn = $carpKeys[$i % count($carpKeys)];
    $cid = $carpetas[$cn];
    $presId = in_array($ext, ['jpg','png']) ? ($presBannerId ?: $presCarruselId) : ($presCarruselId ?: $presBannerId);

    // Descargar a temporal bajo tipo
    $baseTempDir = STORAGE_DOCUMENTOS_PATH . "/$yyyy/$mm/$tid/_tmp";
    ensureDir($baseTempDir);
    $fname = "sample_" . $ext . "_" . date('YmdHis') . '_' . mt_rand(1000,9999) . "." . $ext;
    $tempAbs = $baseTempDir . "/" . $fname;
    $ok = downloadFile($url, $tempAbs);
    if (!$ok || !is_file($tempAbs)) { $errors++; $report[] = "$ext: fallo descarga"; continue; }
    $tempRel = "storage/documentos/$yyyy/$mm/$tid/_tmp/$fname";

    // Crear documento
    $data = [
        'nombre_original' => $fname,
        'nombre_fisico' => $fname,
        'descripcion' => "Archivo real $ext ($tn)",
        'version' => '1.0',
        'fecha_vigencia' => date('Y-m-d', strtotime('+180 days')),
        'ruta_fisica' => $tempRel,
        'id_usuario_alta' => $userIdAlta,
        'permisos' => null,
        'id_tipo' => $tid,
        'id_estado' => $estadoActivoId
    ];
    $res = $docsModel->crearDocumento($data);
    if (!$res || empty($res['id'])) { $errors++; $report[] = "$ext: fallo crearDocumento"; @unlink($tempAbs); continue; }
    $docId = intval($res['id']);

    // Mover a ruta final
    $finalDir = STORAGE_DOCUMENTOS_PATH . "/$yyyy/$mm/$tid/$docId";
    ensureDir($finalDir);
    $finalAbs = $finalDir . "/" . $fname;
    @rename($tempAbs, $finalAbs);
    $finalRel = "storage/documentos/$yyyy/$mm/$tid/$docId/$fname";
    $docsModel->actualizarRutaPostCreacion($docId, $finalRel);

    // Vincular
    try {
        $vincModel->crear($docId, $cid, $presId, 1, json_encode([]), 1);
    } catch (Exception $e) {
        // si falla la vinculación, mantener el documento activo
    }

    $created++;
    $report[] = "$ext: creado doc_id=$docId tipo=$tn carp=$cn pres_id=" . intval($presId);
}

echo "Creados: $created, Errores: $errors\n";
foreach ($report as $r) { echo $r . "\n"; }
exit(0);

