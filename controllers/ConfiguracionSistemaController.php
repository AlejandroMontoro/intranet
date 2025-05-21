<?php
require_once '../config/config.php';
require_once '../models/ConfiguracionSistemaModel.php';

// Verificar si la solicitud es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
    $config = new ConfiguracionSistemaModel();

    switch ($accion) {
        case 'obtener':
            // Obtener la configuración actual
            $configuracion = $config->obtenerConfiguracion();
            echo json_encode($configuracion);
            break;

        case 'actualizar':
            // Preparar los datos a actualizar
            $datos = [
                'nombre_sistema' => isset($_POST['nombre_sistema']) ? $_POST['nombre_sistema'] : '',
                'descripcion_sistema' => isset($_POST['descripcion_sistema']) ? $_POST['descripcion_sistema'] : '',
                'version_sistema' => isset($_POST['version_sistema']) ? $_POST['version_sistema'] : '',
                'session_timeout_minutos' => isset($_POST['session_timeout_minutos']) ? $_POST['session_timeout_minutos'] : 30,
                'modo_mantenimiento' => isset($_POST['modo_mantenimiento']) ? $_POST['modo_mantenimiento'] : 0,
                'mensaje_mantenimiento' => isset($_POST['mensaje_mantenimiento']) ? $_POST['mensaje_mantenimiento'] : '',
                'usuario_ultima_modificacion' => isset($_POST['usuario_ultima_modificacion']) ? $_POST['usuario_ultima_modificacion'] : 1
            ];

            // Procesar el logo si se ha subido uno nuevo
            if (isset($_FILES['logo_sistema']) && $_FILES['logo_sistema']['error'] === UPLOAD_ERR_OK) {
                $archivo_tmp = $_FILES['logo_sistema']['tmp_name'];
                $extension = pathinfo($_FILES['logo_sistema']['name'], PATHINFO_EXTENSION);
                $nombre_archivo = 'logo_sistema.' . $extension; // Usar nombre fijo "logo_sistema" con la extensión original
                $ruta_destino = '../assets/img/' . $nombre_archivo;
                
                // Mover el archivo a la carpeta de destino
                if (move_uploaded_file($archivo_tmp, $ruta_destino)) {
                    $datos['logo_sistema'] = $nombre_archivo;
                }
            }

            // Actualizar la configuración
            $resultado = $config->actualizarConfiguracion($datos);
            echo json_encode(['success' => $resultado, 'message' => $resultado ? 'Configuración actualizada correctamente' : 'Error al actualizar la configuración']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
