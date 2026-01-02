<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexión BD\n"; exit(1); }

function execq($conn, $sql){
  $ok = mysqli_query($conn, $sql);
  if (!$ok) { echo "ERR: " . mysqli_error($conn) . "\n"; }
  else { echo "OK: $sql\n"; }
  return $ok;
}

// 1) Convertir emails vacíos a NULL para evitar duplicados de ''
execq($conn, "UPDATE `core_usuarios` SET email = NULL WHERE email = ''");

// 2) Hacer la columna email NULLABLE (sin valor por defecto '')
execq($conn, "ALTER TABLE `core_usuarios` MODIFY `email` VARCHAR(255) NULL");

// 3) Asegurar índice único en email (permite múltiples NULL)
$idxExists = false;
$res = mysqli_query($conn, "SHOW INDEX FROM `core_usuarios`");
if ($res) {
  while ($row = mysqli_fetch_assoc($res)) {
    if ((string)$row['Column_name'] === 'email' && (int)$row['Non_unique'] === 0) { $idxExists = true; break; }
  }
  mysqli_free_result($res);
}
if (!$idxExists) {
  execq($conn, "ALTER TABLE `core_usuarios` ADD UNIQUE KEY `uniq_email` (`email`)");
}

// 4) Reporte final
$r = mysqli_query($conn, "SELECT COUNT(*) AS total, SUM(CASE WHEN email IS NULL THEN 1 ELSE 0 END) AS sin_email FROM `core_usuarios`");
$row = $r ? mysqli_fetch_assoc($r) : ['total'=>null,'sin_email'=>null];
echo "usuarios_total=" . ($row['total']===null?"null":$row['total']) . "\n";
echo "usuarios_sin_email=" . ($row['sin_email']===null?"null":$row['sin_email']) . "\n";

exit(0);
