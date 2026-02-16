<?php
// Debug User 131 Context
session_start();
$_SESSION['user_data'] = [
    'id_usuario' => 131,
    'rol_id' => 2,
    'nombre_rol' => 'Usuario'
];
$_SESSION['user_id'] = 131;
$_SESSION['rol_id'] = 2;
$_SESSION['nombre_rol'] = 'Usuario';

define('BASE_PATH', 'C:/xampp/htdocs/intranet');
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/models/MenuModel.php';
require_once BASE_PATH . '/models/DocumentosModel.php';

echo "=== CHECKING MENUS ===\n";
$menuModel = new MenuModel();
$menus = $menuModel->getMenusByRole(2);
print_r($menus);

echo "\n=== CHECKING DOCUMENTS & VISTOS ===\n";
$docModel = new DocumentosModel();
// We need to simulate what DocumentosController does
// It calls listarDocumentosAcl or listarDocumentosVisiblesAcl
// Let's assume ACL is OFF for now or check it
$acl = false; // We can check if method exists or just try both
if (method_exists($docModel, 'listarDocumentosVisiblesAcl')) {
    echo "Calling listarDocumentosVisiblesAcl(2)...\n";
    $docs = $docModel->listarDocumentosVisiblesAcl(2);
} else {
    echo "Calling listarDocumentos()...\n";
    $docs = $docModel->listarDocumentos();
}

echo "Docs count: " . (is_array($docs) ? count($docs) : 'Not array') . "\n";
if (is_array($docs) && count($docs) > 0) {
    echo "First doc sample:\n";
    print_r($docs[0]);
}

// Check vistos
echo "\n=== CHECKING VISTOS (Audit Log) ===\n";
// We need to query the audit log table directly or use a model if available
// DocumentosController uses $this->getVistosIds($userId) which queries 'bitacora_usuarios'
// Let's manually query it
$db = getDBConnection();
$sql = "SELECT DISTINCT detalles FROM bitacora_usuarios 
        WHERE usuario_id = 131 
        AND evento IN ('DOCUMENTOS_PREVISUALIZAR', 'DOCUMENTOS_DESCARGAR')";
$stmt = $db->query($sql);
$vistos = [];
if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        // detalles usually contains "ID: 123" or JSON
        // Let's inspect the format
        $vistos[] = $row['detalles'];
    }
}
echo "Raw Vistos entries: " . count($vistos) . "\n";
print_r(array_slice($vistos, 0, 5));

?>