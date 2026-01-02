<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "conn_err\n"; exit(1); }
mysqli_begin_transaction($conn);
mysqli_query($conn, "DELETE FROM documentos_vinculacion");
mysqli_query($conn, "DELETE FROM documentos_versiones");
mysqli_query($conn, "DELETE FROM documentos");
mysqli_commit($conn);
$r1 = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM documentos");
$r2 = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM documentos_versiones");
$r3 = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM documentos_vinculacion");
$a1 = $r1 ? mysqli_fetch_assoc($r1) : ['cnt'=>null];
$a2 = $r2 ? mysqli_fetch_assoc($r2) : ['cnt'=>null];
$a3 = $r3 ? mysqli_fetch_assoc($r3) : ['cnt'=>null];
echo "doc_count=" . ($a1['cnt']===null?"null":$a1['cnt']) . "\n";
echo "ver_count=" . ($a2['cnt']===null?"null":$a2['cnt']) . "\n";
echo "vinc_count=" . ($a3['cnt']===null?"null":$a3['cnt']) . "\n";
