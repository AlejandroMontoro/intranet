<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexion BD\n"; exit(1); }

function getIdByName($conn, $table, $idCol, $nameCol, $name) {
    $stmt = mysqli_prepare($conn, "SELECT $idCol AS id FROM $table WHERE LOWER($nameCol)=LOWER(?) LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ? intval($row['id']) : null;
}

function getConfigByTipo($conn, $idTipo) {
    $stmt = mysqli_prepare($conn, "SELECT id_config FROM documentos_config_visual WHERE id_tipo_documento=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $idTipo);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ? intval($row['id_config']) : null;
}

function crearConfig($conn, $idTipo, $idCarpeta, $idPresentacion, $rolesJson) {
    $stmt = mysqli_prepare($conn, "INSERT INTO documentos_config_visual (id_tipo_documento, id_carpeta_defecto, id_presentacion, visible_para_roles) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($stmt, "iiis", $idTipo, $idCarpeta, $idPresentacion, $rolesJson);
    $ok = mysqli_stmt_execute($stmt);
    $id = $ok ? mysqli_insert_id($conn) : null;
    mysqli_stmt_close($stmt);
    return $id;
}

function actualizarConfig($conn, $idConfig, $idTipo, $idCarpeta, $idPresentacion, $rolesJson) {
    $stmt = mysqli_prepare($conn, "UPDATE documentos_config_visual SET id_tipo_documento=?, id_carpeta_defecto=?, id_presentacion=?, visible_para_roles=? WHERE id_config=?");
    mysqli_stmt_bind_param($stmt, "iiisi", $idTipo, $idCarpeta, $idPresentacion, $rolesJson, $idConfig);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

$map = [
    ['tipo'=>'Aviso','carpeta'=>'General','presentacion'=>'Banner'],
    ['tipo'=>'Circular','carpeta'=>'Administración','presentacion'=>'Carrusel'],
    ['tipo'=>'Política','carpeta'=>'Seguridad','presentacion'=>'Banner'],
    ['tipo'=>'Procedimiento','carpeta'=>'Operaciones','presentacion'=>'Carrusel'],
    ['tipo'=>'Formato','carpeta'=>'Recursos Humanos','presentacion'=>'Banner']
];

$rolesJson = json_encode([]);
$results = [];
foreach ($map as $m) {
    $idTipo = getIdByName($conn, 'documentos_tipo', 'id_tipo', 'nombre', $m['tipo']);
    $idCarpeta = getIdByName($conn, 'documentos_carpetas', 'id_carpeta', 'nombre', $m['carpeta']);
    $idPresentacion = getIdByName($conn, 'documentos_presentacion_tipo', 'id_presentacion', 'nombre', $m['presentacion']);
    if (!$idTipo || !$idCarpeta || !$idPresentacion) { $results[] = $m['tipo'] . ': ERROR ids'; continue; }
    $idConfig = getConfigByTipo($conn, $idTipo);
    if ($idConfig) {
        $ok = actualizarConfig($conn, $idConfig, $idTipo, $idCarpeta, $idPresentacion, $rolesJson);
        $results[] = $m['tipo'] . ': actualizado=' . ($ok ? '1' : '0');
    } else {
        $id = crearConfig($conn, $idTipo, $idCarpeta, $idPresentacion, $rolesJson);
        $results[] = $m['tipo'] . ': creado_id=' . (($id && $id>0) ? $id : '0');
    }
}

foreach ($results as $r) { echo $r . "\n"; }
exit(0);

