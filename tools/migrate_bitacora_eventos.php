<?php
// Script de migración: crea la tabla bitacora_eventos si no existe
// Uso: php tools/migrate_bitacora_eventos.php

require_once __DIR__ . '/../config/config.php';

function tableExists(mysqli $conn, string $table, string $dbName): bool {
    $sql = "SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $dbName, $table);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

function createBitacoraTable(mysqli $conn): bool {
    $sql = <<<SQL
CREATE TABLE IF NOT EXISTS `bitacora_eventos` (
  `id_evento` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `accion` VARCHAR(64) NOT NULL,
  `estado_evento` ENUM('exito','error','denegado') NOT NULL,
  `id_usuario` INT NULL,
  `id_rol` INT NULL,
  `tipo_recurso` VARCHAR(64) NULL,
  `id_recurso` INT NULL,
  `descripcion` VARCHAR(255) NULL,
  `direccion_ip` VARCHAR(45) NULL,
  `agente_usuario` VARCHAR(255) NULL,
  `id_sesion` VARCHAR(128) NULL,
  `id_solicitud` VARCHAR(64) NULL,
  `origen` VARCHAR(32) NULL,
  `metodo_http` VARCHAR(16) NULL,
  `ruta` VARCHAR(255) NULL,
  `fecha_hora` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_accion_fecha` (`accion`, `fecha_hora`),
  INDEX `idx_usuario_fecha` (`id_usuario`, `fecha_hora`),
  INDEX `idx_tipo_recurso_fecha` (`tipo_recurso`, `fecha_hora`),
  INDEX `idx_estado_fecha` (`estado_evento`, `fecha_hora`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

    return $conn->query($sql) === TRUE;
}

// Ejecutar migración
$conn = getDbConnection();
if (!$conn) {
    echo "[ERROR] No se pudo obtener conexión a la base de datos" . PHP_EOL;
    exit(1);
}

$dbName = DB_NAME;
if (tableExists($conn, 'bitacora_eventos', $dbName)) {
    echo "[OK] La tabla 'bitacora_eventos' ya existe en la base '$dbName'." . PHP_EOL;
    exit(0);
}

echo "[INFO] Creando tabla 'bitacora_eventos' en la base '$dbName'..." . PHP_EOL;
if (createBitacoraTable($conn)) {
    echo "[OK] Tabla creada exitosamente." . PHP_EOL;
    exit(0);
} else {
    echo "[ERROR] Falló la creación de la tabla: " . $conn->error . PHP_EOL;
    exit(1);
}