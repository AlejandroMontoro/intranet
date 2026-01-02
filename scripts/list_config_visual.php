<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexion BD\n"; exit(1); }
$sql = "SELECT v.id_config, t.nombre AS tipo, s.nombre AS carpeta, p.nombre AS presentacion, v.visible_para_roles FROM documentos_config_visual v LEFT JOIN documentos_tipo t ON v.id_tipo_documento=t.id_tipo LEFT JOIN documentos_carpetas s ON v.id_carpeta_defecto=s.id_carpeta LEFT JOIN documentos_presentacion_tipo p ON v.id_presentacion=p.id_presentacion ORDER BY t.nombre";
$res = mysqli_query($conn, $sql);
if (!$res) { echo "ERROR consulta\n"; exit(1); }
while ($row = mysqli_fetch_assoc($res)) { echo $row['id_config'] . " | " . $row['tipo'] . " | " . $row['carpeta'] . " | " . $row['presentacion'] . " | " . $row['visible_para_roles'] . "\n"; }
exit(0);

