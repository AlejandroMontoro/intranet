<?php
/**
 * Script de pruebas para validar las mejoras del sistema de menús
 * Incluye pruebas para:
 * - Validación de orden duplicado
 * - Prevención de referencias circulares
 * - Prevención de eliminación de menús con hijos
 * - Manejo mejorado de errores
 */

require_once 'config/config.php';
require_once 'models/MenuModel.php';

class MenuValidationTest {
    private $menuModel;
    private $testResults = [];
    
    public function __construct() {
        $this->menuModel = new MenuModel();
    }
    
    public function runAllTests() {
        echo "<h1>🧪 Pruebas de Validación del Sistema de Menús</h1>";
        echo "<style>
            .test-pass { color: green; font-weight: bold; }
            .test-fail { color: red; font-weight: bold; }
            .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
            .test-result { margin: 10px 0; padding: 8px; border-radius: 3px; }
            .pass { background-color: #d4edda; border-color: #c3e6cb; }
            .fail { background-color: #f8d7da; border-color: #f5c6cb; }
        </style>";
        
        $this->testDuplicateOrderValidation();
        $this->testCircularReferenceValidation();
        $this->testDeleteMenuWithChildren();
        $this->testErrorHandling();
        
        $this->showSummary();
    }
    
    private function testDuplicateOrderValidation() {
        echo "<div class='test-section'>";
        echo "<h2>🔢 Prueba: Validación de Orden Duplicado</h2>";
        
        // Obtener menús existentes para encontrar un orden ya usado
        $menus = $this->menuModel->getAllMenus();
        $existingOrder = null;
        $existingParent = null;
        
        foreach ($menus as $menu) {
            if ($menu['orden'] && $menu['menu_padre_id']) {
                $existingOrder = $menu['orden'];
                $existingParent = $menu['menu_padre_id'];
                break;
            }
        }
        
        if ($existingOrder && $existingParent) {
            // Intentar crear un menú con orden duplicado
            $result = $this->menuModel->insertMenu([
                'nombre_menu' => 'Test Orden Duplicado',
                'data_url' => '/test-duplicado',
                'icono' => 'bi bi-test',
                'orden' => $existingOrder,
                'menu_padre_id' => $existingParent
            ]);
            
            $this->addTestResult(
                "Validación de orden duplicado",
                !$result['success'] && $result['code'] === 'DUPLICATE_ORDER',
                $result['success'] ? "❌ Permitió orden duplicado" : "✅ Rechazó orden duplicado correctamente"
            );
        } else {
            $this->addTestResult(
                "Validación de orden duplicado",
                false,
                "⚠️ No se encontraron menús con orden para probar"
            );
        }
        
        echo "</div>";
    }
    
    private function testCircularReferenceValidation() {
        echo "<div class='test-section'>";
        echo "<h2>🔄 Prueba: Validación de Referencias Circulares</h2>";
        
        // Crear un menú padre temporal
        $parentResult = $this->menuModel->insertMenu([
            'nombre_menu' => 'Test Padre Circular',
            'data_url' => '/test-padre',
            'icono' => 'bi bi-test',
            'orden' => 999,
            'menu_padre_id' => null
        ]);
        
        if ($parentResult['success']) {
            $parentId = $parentResult['id'];
            
            // Crear un menú hijo
            $childResult = $this->menuModel->insertMenu([
                'nombre_menu' => 'Test Hijo Circular',
                'data_url' => '/test-hijo',
                'icono' => 'bi bi-test',
                'orden' => 1,
                'menu_padre_id' => $parentId
            ]);
            
            if ($childResult['success']) {
                $childId = $childResult['id'];
                
                // Intentar hacer que el padre sea hijo del hijo (referencia circular)
                $circularResult = $this->menuModel->updateMenu($parentId, [
                    'nombre_menu' => 'Test Padre Circular',
                    'data_url' => '/test-padre',
                    'icono' => 'bi bi-test',
                    'orden' => 999,
                    'menu_padre_id' => $childId
                ]);
                
                $this->addTestResult(
                    "Validación de referencia circular",
                    !$circularResult['success'] && $circularResult['code'] === 'CIRCULAR_REFERENCE',
                    $circularResult['success'] ? "❌ Permitió referencia circular" : "✅ Rechazó referencia circular correctamente"
                );
                
                // Limpiar menús de prueba
                $this->menuModel->deleteMenu($childId);
            }
            
            $this->menuModel->deleteMenu($parentId);
        } else {
            $this->addTestResult(
                "Validación de referencia circular",
                false,
                "⚠️ No se pudo crear menú padre para la prueba"
            );
        }
        
        echo "</div>";
    }
    
    private function testDeleteMenuWithChildren() {
        echo "<div class='test-section'>";
        echo "<h2>🗑️ Prueba: Prevención de Eliminación de Menús con Hijos</h2>";
        
        // Buscar un menú que tenga submenús
        $menus = $this->menuModel->getAllMenus();
        $parentWithChildren = null;
        
        foreach ($menus as $menu) {
            if ($this->menuModel->hasSubmenus($menu['id'])) {
                $parentWithChildren = $menu;
                break;
            }
        }
        
        if ($parentWithChildren) {
            $result = $this->menuModel->deleteMenu($parentWithChildren['id']);
            
            $this->addTestResult(
                "Prevención de eliminación con hijos",
                !$result['success'] && $result['code'] === 'HAS_CHILDREN',
                $result['success'] ? "❌ Permitió eliminar menú con hijos" : "✅ Previno eliminación de menú con hijos"
            );
        } else {
            $this->addTestResult(
                "Prevención de eliminación con hijos",
                false,
                "⚠️ No se encontraron menús con hijos para probar"
            );
        }
        
        echo "</div>";
    }
    
    private function testErrorHandling() {
        echo "<div class='test-section'>";
        echo "<h2>⚠️ Prueba: Manejo de Errores</h2>";
        
        // Probar inserción con datos inválidos
        $invalidResult = $this->menuModel->insertMenu([
            'nombre_menu' => '', // Nombre vacío
            'data_url' => '/test',
            'icono' => 'bi bi-test',
            'orden' => 'invalid', // Orden inválido
            'menu_padre_id' => null
        ]);
        
        $this->addTestResult(
            "Manejo de datos inválidos",
            !$invalidResult['success'] && in_array($invalidResult['code'], ['REQUIRED_FIELD', 'INVALID_ORDER']),
            $invalidResult['success'] ? "❌ Aceptó datos inválidos" : "✅ Rechazó datos inválidos correctamente"
        );
        
        // Probar eliminación con ID inválido
        $deleteInvalidResult = $this->menuModel->deleteMenu(-1);
        
        $this->addTestResult(
            "Manejo de ID inválido en eliminación",
            !$deleteInvalidResult['success'] && $deleteInvalidResult['code'] === 'INVALID_ID',
            $deleteInvalidResult['success'] ? "❌ Aceptó ID inválido" : "✅ Rechazó ID inválido correctamente"
        );
        
        echo "</div>";
    }
    
    private function addTestResult($testName, $passed, $message) {
        $this->testResults[] = [
            'name' => $testName,
            'passed' => $passed,
            'message' => $message
        ];
        
        $class = $passed ? 'pass' : 'fail';
        $status = $passed ? 'PASS' : 'FAIL';
        
        echo "<div class='test-result $class'>";
        echo "<strong>$testName:</strong> <span class='test-$class'>[$status]</span><br>";
        echo "$message";
        echo "</div>";
    }
    
    private function showSummary() {
        $totalTests = count($this->testResults);
        $passedTests = array_filter($this->testResults, function($result) {
            return $result['passed'];
        });
        $passedCount = count($passedTests);
        $failedCount = $totalTests - $passedCount;
        
        echo "<div class='test-section'>";
        echo "<h2>📊 Resumen de Pruebas</h2>";
        echo "<p><strong>Total de pruebas:</strong> $totalTests</p>";
        echo "<p><strong class='test-pass'>Pruebas exitosas:</strong> $passedCount</p>";
        echo "<p><strong class='test-fail'>Pruebas fallidas:</strong> $failedCount</p>";
        
        if ($failedCount === 0) {
            echo "<div class='test-result pass'>";
            echo "🎉 <strong>¡Todas las pruebas pasaron exitosamente!</strong>";
            echo "<br>El sistema de menús está funcionando correctamente con todas las validaciones implementadas.";
            echo "</div>";
        } else {
            echo "<div class='test-result fail'>";
            echo "⚠️ <strong>Algunas pruebas fallaron.</strong>";
            echo "<br>Revise los resultados anteriores para identificar los problemas.";
            echo "</div>";
        }
        
        echo "</div>";
    }
}

// Ejecutar las pruebas
$tester = new MenuValidationTest();
$tester->runAllTests();
?>