<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexión BD\n"; exit(1); }

function insertIfNotExists($conn, $table, $nameCol, $name, $activoCol) {
    $q1 = "SELECT 1 FROM $table WHERE $nameCol = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $q1);
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $exists = $res && mysqli_fetch_row($res);
    mysqli_stmt_close($stmt);
    if ($exists) { return false; }
    $q2 = "INSERT INTO $table ($nameCol,$activoCol) VALUES (?,?)";
    $stmt2 = mysqli_prepare($conn, $q2);
    $activo = 1;
    mysqli_stmt_bind_param($stmt2, "si", $name, $activo);
    $ok = mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);
    return $ok;
}

$tipos = ["Aviso","Circular","Política","Procedimiento","Formato"];
$presentaciones = ["Banner","Carrusel"];
$carpetas = ["General","Recursos Humanos","Seguridad","Sistemas","Administración","Operaciones"];

$sum = [];
$sum["tipos"] = ["insertados"=>0,"existentes"=>0];
foreach ($tipos as $n) { $ok = insertIfNotExists($conn, "documentos_tipo", "nombre", $n, "activo"); if ($ok) { $sum["tipos"]["insertados"]++; } else { $sum["tipos"]["existentes"]++; } }
$sum["presentaciones"] = ["insertados"=>0,"existentes"=>0];
foreach ($presentaciones as $n) { $ok = insertIfNotExists($conn, "documentos_presentacion_tipo", "nombre", $n, "activo"); if ($ok) { $sum["presentaciones"]["insertados"]++; } else { $sum["presentaciones"]["existentes"]++; } }
$sum["carpetas"] = ["insertados"=>0,"existentes"=>0];
foreach ($carpetas as $n) { $ok = insertIfNotExists($conn, "documentos_carpetas", "nombre", $n, "activo"); if ($ok) { $sum["carpetas"]["insertados"]++; } else { $sum["carpetas"]["existentes"]++; } }

echo "Resultados de inserción:\n";
foreach ($sum as $k => $v) { echo $k . ": insertados=" . $v["insertados"] . ", existentes=" . $v["existentes"] . "\n"; }
exit(0);

