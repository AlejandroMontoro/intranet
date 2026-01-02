<?php
// Script de resiembra de documentos para entorno local
// Uso: php scripts/reseed.php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/DocumentosModel.php';
require_once __DIR__ . '/../models/DocumentosVinculacionModel.php';

$conn = getDbConnection();
$model = new DocumentosModel($conn);
$vinc = new DocumentosVinculacionModel($conn);

function delDir($d){
    if (!is_dir($d)) return;
    foreach (scandir($d) as $i) {
        if ($i === '.' || $i === '..') continue;
        $p = $d . '/' . $i;
        if (is_dir($p)) { delDir($p); @rmdir($p); }
        else { @unlink($p); }
    }
}

// Borrar tablas principales
mysqli_query($conn, "DELETE FROM documentos_versiones");
mysqli_query($conn, "DELETE FROM documentos_vinculacion");
mysqli_query($conn, "DELETE FROM documentos");

// Limpiar almacenamiento
$yyyy = date('Y');
$mm = date('m');
delDir(STORAGE_DOCUMENTOS_PATH); @mkdir(STORAGE_DOCUMENTOS_PATH, 0755, true);
delDir(STORAGE_ELIMINADOS_PATH); @mkdir(STORAGE_ELIMINADOS_PATH, 0755, true);
delDir(STORAGE_VENCIDOS_PATH); @mkdir(STORAGE_VENCIDOS_PATH, 0755, true);

$tipos = $model->listarTipos();
$estadoActivoId = $model->obtenerEstadoIdPorNombre('Activo');
if (!$estadoActivoId) { $estadoActivoId = 1; }

$carpetas = [];
$rs = mysqli_query($conn, "SELECT id_carpeta, nombre FROM documentos_carpetas WHERE activo=1 ORDER BY nombre");
if (!$rs) { $rs = mysqli_query($conn, "SELECT id_carpeta, nombre FROM documentos_carpetas ORDER BY nombre"); }
while ($rs && ($row = mysqli_fetch_assoc($rs))) { $carpetas[] = $row; }

$pres = [];
$rp = mysqli_query($conn, "SELECT id_modo_vista, nombre FROM documentos_modos_vista WHERE activo=1 ORDER BY nombre");
if (!$rp) { $rp = mysqli_query($conn, "SELECT id_modo_vista, nombre FROM documentos_modos_vista ORDER BY nombre"); }
while ($rp && ($rowp = mysqli_fetch_assoc($rp))) { $pres[] = $rowp; }

function findPres($pres, $needle) {
    foreach ($pres as $p) { if (stripos($p['nombre'], $needle) !== false) { return intval($p['id_modo_vista']); } }
    return isset($pres[0]['id_modo_vista']) ? intval($pres[0]['id_modo_vista']) : 1;
}

$exts = ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','jpg','png','mp4'];
$usuario = 1;

foreach ($carpetas as $sec) {
    foreach ($tipos as $tipo) {
        foreach ($exts as $ext) {
            for ($i=0; $i<5; $i++) {
                $nombre = 'Demo ' . ($tipo['nombre'] ?? ('Tipo'.$tipo['id_tipo'])) . ' - ' . ($sec['nombre'] ?? ('Carpeta'.$sec['id_carpeta'])) . ' (' . strtoupper($ext) . ') #' . ($i+1);
                $safeBase = preg_replace('/[^a-zA-Z0-9_\-]/','_', $nombre);
                $filename = $safeBase . '_' . date('YmdHis') . '_' . mt_rand(1000,9999) . '.' . $ext;
                $tipoId = intval($tipo['id_tipo']);
                $baseDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId;
                if (!is_dir($baseDir)) { @mkdir($baseDir, 0755, true); }
                $provRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $filename;
                $payload = [
                    'nombre_original' => $nombre,
                    'nombre_fisico'   => $filename,
                    'descripcion'     => 'Documento de prueba',
                    'version'         => '1.0',
                    'fecha_vigencia'  => date('Y-m-d', strtotime('+180 days')),
                    'ruta_fisica'     => $provRel,
                    'id_usuario_alta' => $usuario,
                    'permisos'        => null,
                    'id_tipo'         => $tipoId,
                    'id_estado'       => $estadoActivoId
                ];
                $res = $model->crearDocumento($payload);
                if (!$res || !$res['success'] || empty($res['id'])) { fwrite(STDERR, "Error al crear documento\n"); exit(1); }
                $newId = intval($res['id']);
                $finalDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId;
                if (!is_dir($finalDir)) { @mkdir($finalDir, 0755, true); }
                $finalRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId . '/' . $filename;
                $finalAbs = ROOT_PATH . '/' . $finalRel;
                $dir = dirname($finalAbs);
                if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
                $data = '';
                if ($ext === 'pdf') { $data = "%PDF-1.4\n% demo\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"; }
                elseif ($ext === 'jpg' || $ext === 'jpeg') { $data = "\xFF\xD8\xFF\xE0demo"; }
                elseif ($ext === 'png') { $data = "\x89PNG\r\n\x1A\n"; }
                elseif ($ext === 'txt') { $data = "Documento de prueba"; }
                elseif ($ext === 'mp4') { $data = str_repeat("\0", 1024); }
                else { $data = "Contenido de prueba"; }
                file_put_contents($finalAbs, $data);
                $model->actualizarRutaPostCreacion($newId, $finalRel);
                $pid = null;
                if (in_array($ext, ['jpg','png'])) { $pid = findPres($pres, 'imagen'); }
                elseif ($ext === 'mp4') { $pid = findPres($pres, 'video'); }
                elseif ($ext === 'pdf') { $pid = findPres($pres, 'tabla'); }
                else { $pid = findPres($pres, 'list'); }
                $vinc->crear($newId, intval($sec['id_carpeta']), $pid, 1, '', 1);
            }
        }
        // Asegurar elementos para carrusel/banner
        $carouselPid = findPres($pres, 'carousel');
        if (!$carouselPid) { $carouselPid = findPres($pres, 'banner'); }
        if (!$carouselPid) { $carouselPid = findPres($pres, 'imagen'); }
        for ($i=0; $i<5; $i++) {
            $ext = 'jpg';
            $nombre = 'Destacado ' . ($tipo['nombre'] ?? ('Tipo'.$tipo['id_tipo'])) . ' - ' . ($sec['nombre'] ?? ('Carpeta'.$sec['id_carpeta'])) . ' #' . ($i+1);
            $safeBase = preg_replace('/[^a-zA-Z0-9_\-]/','_', $nombre);
            $filename = $safeBase . '_' . date('YmdHis') . '_' . mt_rand(1000,9999) . '.' . $ext;
            $tipoId = intval($tipo['id_tipo']);
            $provRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $filename;
            $payload = [
                'nombre_original' => $nombre,
                'nombre_fisico'   => $filename,
                'descripcion'     => 'Documento destacado de prueba',
                'version'         => '1.0',
                'fecha_vigencia'  => date('Y-m-d', strtotime('+180 days')),
                'ruta_fisica'     => $provRel,
                'id_usuario_alta' => $usuario,
                'permisos'        => null,
                'id_tipo'         => $tipoId,
                'id_estado'       => $estadoActivoId
            ];
            $res = $model->crearDocumento($payload);
            if (!$res || !$res['success'] || empty($res['id'])) { fwrite(STDERR, "Error al crear destacado\n"); exit(1); }
            $newId = intval($res['id']);
            $finalRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId . '/' . $filename;
            $finalAbs = ROOT_PATH . '/' . $finalRel;
            @mkdir(dirname($finalAbs), 0755, true);
            file_put_contents($finalAbs, "\xFF\xD8\xFF\xE0demo");
            $model->actualizarRutaPostCreacion($newId, $finalRel);
            $vinc->crear($newId, intval($sec['id_carpeta']), $carouselPid, 1, '', 1);
        }
    }
}

echo json_encode(['success'=>true]);
