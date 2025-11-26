<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');
// Support CLI arg as rol_id when run via PHP CLI
$cliRolId = isset($argv) && isset($argv[1]) ? (int)$argv[1] : 0;
$rolId = isset($_GET['rol_id']) ? (int)$_GET['rol_id'] : $cliRolId;
if ($rolId <= 0) {
    echo json_encode(['success'=>false,'message'=>'rol_id requerido']);
    exit(0);
}
$conn = getDbConnection();
$sql = "SELECT m.id, m.nombre_menu, m.menu_padre_id, m.orden FROM menus m INNER JOIN rol_menu rm ON m.id = rm.menu_id WHERE rm.rol_id = ? ORDER BY m.orden, m.nombre_menu";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $rolId);
$stmt->execute();
$res = $stmt->get_result();
$rows = [];
while ($row = $res->fetch_assoc()) { $rows[] = $row; }
echo json_encode(['success'=>true,'data'=>$rows], JSON_UNESCAPED_UNICODE);
exit(0);