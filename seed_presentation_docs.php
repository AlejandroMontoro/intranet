<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/DocumentosModel.php';
require_once __DIR__ . '/models/DocumentosVinculacionModel.php';
require_once __DIR__ . '/models/DocumentosPresentacionModel.php';
require_once __DIR__ . '/models/DocumentosCarpetaModel.php';

// Helper to copy file
function copySample($source, $destDir, $prefix) {
    if (!file_exists($source)) {
        throw new Exception("Sample file not found: $source");
    }
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    $ext = pathinfo($source, PATHINFO_EXTENSION);
    $filename = $prefix . '_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $dest = $destDir . '/' . $filename;
    if (!copy($source, $dest)) {
        throw new Exception("Failed to copy file to $dest");
    }
    return $filename;
}

try {
    echo "Starting seeding...\n";
    $conn = getDbConnection();
    
    // Models
    $docModel = new DocumentosModel($conn);
    $vincModel = new DocumentosVinculacionModel($conn);
    $presModel = new DocumentosPresentacionModel($conn);
    $carpetaModel = new DocumentosCarpetaModel($conn);

    // Get dependencies
    $tipos = $docModel->listarTipos();
    $estados = $docModel->listarEstados();
    
    if (empty($tipos) || empty($estados)) {
        throw new Exception("Missing Tipos or Estados in DB");
    }
    
    $idTipo = $tipos[0]['id_tipo'];
    $idEstado = $estados[0]['id_estado']; // Assuming first one is active/valid
    
    // Find 'Publicado' or 'Activo' state if possible
    foreach ($estados as $e) {
        if (stripos($e['nombre'], 'publicado') !== false || stripos($e['nombre'], 'activo') !== false) {
            $idEstado = $e['id_estado'];
            break;
        }
    }

    echo "Using Tipo: $idTipo, Estado: $idEstado\n";

    // Get Carpeta "Pruebas de Presentación"
    $carpetaNombre = "Pruebas de Presentación";
    $carpetas = $carpetaModel->listar();
    $idCarpeta = null;
    foreach ($carpetas as $s) {
        if ($s['nombre'] === $carpetaNombre) {
            $idCarpeta = $s['id_carpeta'];
            break;
        }
    }
    
    if (!$idCarpeta) {
        echo "Creating carpeta '$carpetaNombre'...\n";
        $idCarpeta = $carpetaModel->crear($carpetaNombre, 1);
        echo "Created Carpeta ID: $idCarpeta\n";
    } else {
        echo "Using Carpeta ID: $idCarpeta\n";
    }

    // Get Presentation Types
    $presentaciones = $presModel->listar();
    echo "Found " . count($presentaciones) . " presentation types.\n";

    $sampleImg = __DIR__ . '/storage/samples/sample.jpg';
    $samplePdf = __DIR__ . '/storage/samples/sample.pdf';
    
    // Create samples if not exist (dummy)
    if (!file_exists(__DIR__ . '/storage/samples')) {
        mkdir(__DIR__ . '/storage/samples', 0755, true);
    }
    if (!file_exists($sampleImg)) {
        // Create a 1x1 jpg dummy
        $im = imagecreatetruecolor(100, 100);
        $red = imagecolorallocate($im, 255, 0, 0);
        imagefill($im, 0, 0, $red);
        imagejpeg($im, $sampleImg);
        imagedestroy($im);
    }
    if (!file_exists($samplePdf)) {
        file_put_contents($samplePdf, "Dummy PDF Content for testing.");
    }

    $yyyy = date('Y');
    $mm = date('m');
    $baseStorage = STORAGE_PATH . '/documentos/' . $yyyy . '/' . $mm . '/' . $idTipo;

    foreach ($presentaciones as $p) {
        $pId = $p['id_presentacion'];
        $pName = $p['nombre'];
        echo "Processing Presentation: $pName (ID: $pId)...\n";

        // Decide file type
        $isImage = in_array(strtolower($pName), ['banner', 'carrusel', 'card']);
        $source = $isImage ? $sampleImg : $samplePdf;
        $prefix = "Test_" . preg_replace('/[^a-zA-Z0-9]/', '', $pName);

        // Copy file
        $filename = copySample($source, $baseStorage, $prefix);
        $rutaFisica = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $idTipo . '/' . $filename;
        
        // Create Document
        $data = [
            'nombre_original' => "Test Document for $pName",
            'nombre_portal' => "Test $pName",
            'nombre_fisico' => $filename,
            'descripcion' => "Auto-generated test document for presentation type: $pName",
            'version' => '1.0',
            'fecha_vigencia' => date('Y-m-d', strtotime('+1 year')),
            'ruta_fisica' => $rutaFisica,
            'id_usuario_alta' => 1, // Assuming admin user ID 1
            'permisos' => null,
            'id_tipo' => $idTipo,
            'id_estado' => $idEstado
        ];

        // Manual insert because crearDocumento might have changed or I want direct control
        $sql = "INSERT INTO documentos (nombre_original, nombre_portal, nombre_fisico, descripcion, version, fecha_vigencia, ruta_fisica, id_usuario_alta, permisos, id_tipo, id_estado, fecha_alta) VALUES (?,?,?,?,?,?,?,?,?,?,?, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssssiisi", 
            $data['nombre_original'], 
            $data['nombre_portal'], 
            $data['nombre_fisico'], 
            $data['descripcion'], 
            $data['version'], 
            $data['fecha_vigencia'], 
            $data['ruta_fisica'], 
            $data['id_usuario_alta'], 
            $data['permisos'], 
            $data['id_tipo'], 
            $data['id_estado']
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $docId = mysqli_insert_id($conn);
            echo "  Created Document ID: $docId\n";
            
            // Link to Folder + Presentation
            $vincId = $vincModel->crear($docId, $idCarpeta, $pId, 0, null, 1);
            echo "  Linked to Folder '$carpetaNombre' with Presentation '$pName' (Vinc ID: $vincId)\n";
            
            // Move file to ID folder if that's the convention?
            // DocumentosController does: .../tipoId/unique (initial) -> .../tipoId/docId/unique (restaurar/update)
            // But creating directly usually stays in .../tipoId/unique until updated?
            // Actually, the controller logic I saw earlier for `crear` was:
            // 1. processDocumentoUpload -> .../tipoId/unique
            // 2. Insert DB
            // 3. That's it. It doesn't move to docId folder immediately in `crear` unless I missed it.
            // Wait, let's re-read DocumentosController::crear
            
        } else {
            echo "  Error creating document: " . mysqli_error($conn) . "\n";
        }
    }
    
    echo "Seeding completed successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
