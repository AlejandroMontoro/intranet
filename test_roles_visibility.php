<?php
// test_roles_visibility.php
// Script para validar la visibilidad de documentos y configuración visual

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/DocumentosModel.php';
require_once __DIR__ . '/models/DocumentosVinculacionModel.php';
require_once __DIR__ . '/models/DocumentosConfigVisualModel.php';

// Simulamos un rol para probar (cambiar ID según necesidad)
$testRoles = [
    ['id' => 1, 'name' => 'Administrador'],
    ['id' => 99, 'name' => 'Rol Test 99'],
    ['id' => null, 'name' => 'Sin Loguear']
];

$conn = getDbConnection();
$docModel = new DocumentosModel($conn);
$vincModel = new DocumentosVinculacionModel($conn);
$cfgModel = new DocumentosConfigVisualModel($conn);

// 1. Obtener datos
$docs = $docModel->listarDocumentos(); 
$vinculaciones = $vincModel->listarTodas();
$configs = $cfgModel->listar();

// Mapas para búsqueda rápida
$docsMap = [];
foreach ($docs as $d) { $docsMap[$d['id_documento']] = $d; }

$cfgMap = [];
foreach ($configs as $c) { 
    $cfgMap[$c['id_tipo_documento']] = $c; 
}

foreach ($testRoles as $roleData) {
    $testRoleId = $roleData['id'];
    $roleName = $roleData['name'];
    
    echo "<h1>Test de Visibilidad - Rol: $roleName (ID: " . var_export($testRoleId, true) . ")</h1>";
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse; width:100%;'>";
    echo "<thead><tr>
            <th>ID Doc</th>
            <th>Nombre</th>
            <th>Roles Vinc.</th>
            <th>Roles Config</th>
            <th>¿Es Visible?</th>
            <th>Razón</th>
          </tr></thead><tbody>";

    $countVisible = 0;
    $countHidden = 0;

    foreach ($vinculaciones as $v) {
        if ($v['activo'] != 1) continue;
        
        $doc = isset($docsMap[$v['id_documento']]) ? $docsMap[$v['id_documento']] : null;
        if (!$doc) continue;

        $visible = true;
         $reason = "Visible por defecto";
         
         // 1. Extraer roles de vinculación (siempre)
         $vRoles = [];
         $hasVRoles = false;
         if (!empty($v['visible_para'])) {
             $decoded = json_decode($v['visible_para'], true);
             if (is_array($decoded) && count($decoded) > 0) {
                 $vRoles = $decoded;
                 $hasVRoles = true;
             }
         }

         // Si es admin (ID 1), siempre visible (bypass de reglas)
         if ($testRoleId === 1) {
              $reason = "Visible por ser Administrador (Superusuario)";
         } else {
             // Aplicar reglas solo si NO es admin
             
             // 1. Validación Vinculación
             if ($hasVRoles) {
                 if (!$testRoleId || !in_array($testRoleId, $vRoles)) {
                     $visible = false;
                     $reason = "Restringido por Vinculación";
                 }
             }
             
             // 2. Validación Configuración Visual
             if ($visible && !$hasVRoles) {
                 $typeId = $doc['id_tipo']; 
                 $cfg = isset($cfgMap[$typeId]) ? $cfgMap[$typeId] : null;
                 
                 if ($cfg && (string)$cfg['id_presentacion'] === (string)$v['id_presentacion']) {
                     $cRoles = [];
                     if (!empty($cfg['visible_para_roles'])) {
                         $decoded = json_decode($cfg['visible_para_roles'], true);
                         if (is_array($decoded) && count($decoded) > 0) {
                             $cRoles = $decoded;
                             if (!$testRoleId || !in_array($testRoleId, $cRoles)) {
                                 $visible = false;
                                 $reason = "Restringido por Config Visual";
                             } else {
                                 $reason = "Permitido por Config Visual";
                             }
                         }
                     }
                 }
             }
         }

        $style = $visible ? "background-color:#e6fffa;" : "background-color:#fff5f5; color:#c53030;";
        if ($visible) $countVisible++; else $countHidden++;

        echo "<tr style='$style'>";
        echo "<td>{$doc['id_documento']}</td>";
        echo "<td>" . htmlspecialchars($doc['nombre_original']) . "</td>";
        echo "<td>" . ($hasVRoles ? implode(', ', $vRoles) : '<em>Todos</em>') . "</td>";
        
        $cfgInfo = isset($cfgMap[$doc['id_tipo']]) ? $cfgMap[$doc['id_tipo']] : null;
        $cfgRolesStr = ($cfgInfo && !empty($cfgInfo['visible_para_roles'])) ? $cfgInfo['visible_para_roles'] : '[]';
        echo "<td>" . htmlspecialchars($cfgRolesStr) . "</td>";
        
        echo "<td>" . ($visible ? 'SÍ' : 'NO') . "</td>";
        echo "<td>$reason</td>";
        echo "</tr>";
    }

    echo "</tbody></table>";
    echo "<p>Total Visibles: $countVisible | Total Ocultos: $countHidden</p>";
    echo "<hr>";
}
?>
