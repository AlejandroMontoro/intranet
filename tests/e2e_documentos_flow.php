<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/DocumentosController.php';
require_once __DIR__ . '/../models/DocumentosModel.php';
require_once __DIR__ . '/../models/DocumentosVinculacionModel.php';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SESSION['user_id'] = 1;
$_SESSION['user_data'] = ['rol_id'=>1,'nombre_rol'=>'Administrador'];
$conn = getDbConnection();
function q($conn,$sql){$res=mysqli_query($conn,$sql);if(!$res){echo "SQL_ERROR\n";exit(1);}return $res;}
function scalar($conn,$sql){$res=q($conn,$sql);$row=mysqli_fetch_row($res);return $row? $row[0]:null;}
$tipoId = scalar($conn,"SELECT id_tipo FROM documentos_tipo LIMIT 1");
if(!$tipoId){q($conn,"INSERT INTO documentos_tipo(nombre,activo) VALUES('General',1)");$tipoId=scalar($conn,"SELECT id_tipo FROM documentos_tipo LIMIT 1");}
// Verificar existencia de tipos de estado
function estadoId($conn,$n){$stmt=mysqli_prepare($conn,"SELECT id_estado FROM documentos_estado WHERE LOWER(nombre)=LOWER(?) LIMIT 1");mysqli_stmt_bind_param($stmt,"s",$n);mysqli_stmt_execute($stmt);$r=mysqli_stmt_get_result($stmt);$row=$r?mysqli_fetch_assoc($r):null;mysqli_stmt_close($stmt);return $row?intval($row['id_estado']):null;}
foreach(['Activo','Desactivado','Vencido','Eliminado'] as $en){$eid=estadoId($conn,$en);if(!$eid){$stmt=mysqli_prepare($conn,"INSERT INTO documentos_estado(nombre,activo) VALUES(?,1)");mysqli_stmt_bind_param($stmt,"s",$en);mysqli_stmt_execute($stmt);mysqli_stmt_close($stmt);}}
$actId=estadoId($conn,'Activo');
$desId=estadoId($conn,'Desactivado');
$venId=estadoId($conn,'Vencido');
$eliId=estadoId($conn,'Eliminado');
$yyyy=date('Y');
$mm=date('m');
$baseDir=STORAGE_DOCUMENTOS_PATH."/".$yyyy."/".$mm."/".$tipoId;
if(!is_dir($baseDir)){@mkdir($baseDir,0755,true);} 
$filename='e2e_'.date('YmdHis').'_test.txt';
$uploadPath=$baseDir.'/'.$filename;
file_put_contents($uploadPath,'E2E');
$relative='storage/documentos/'.$yyyy.'/'.$mm.'/'.$tipoId.'/'.$filename;
// Insert sin carpeta
$stmt=mysqli_prepare($conn,"INSERT INTO documentos (nombre_original, nombre_fisico, descripcion, version, fecha_vigencia, ruta_fisica, id_usuario_alta, permisos, id_tipo, id_estado) VALUES (?,?,?,?,?,?,?,?,?,?)");
$desc='Prueba';$ver='1.0';$vig=null;$perm=json_encode([1]);$uid=1;$est=$desId;$orig='e2e.txt';
mysqli_stmt_bind_param($stmt,"ssssssisii",$orig,$filename,$desc,$ver,$vig,$relative,$uid,$perm,$tipoId,$est);
mysqli_stmt_execute($stmt);
$docId=mysqli_insert_id($conn);
mysqli_stmt_close($stmt);
$vis=json_encode([1]);$orden=1;
// Vinculacion sin id_carpeta, usando NULL por defecto para prueba
q($conn,"INSERT INTO documentos_vinculacion (id_documento,id_carpeta,id_presentacion,orden,visible_para,activo) VALUES ($docId,NULL,NULL,$orden,'".mysqli_real_escape_string($conn,$vis)."',1)");
$controller = new DocumentosController();
$_POST = [
  'id_documento'=>$docId,
  'nombre_original'=>'e2e.txt',
  'descripcion'=>'Prueba vencido',
  'version'=>'1.1',
  'fecha_vigencia'=>'',
  'id_tipo'=>$tipoId,
  'id_estado'=>$venId
];
ob_start();
$ref=new ReflectionClass($controller);
$m=$ref->getMethod('actualizar');
$m->setAccessible(true);
$m->invoke($controller);
$out1=ob_get_clean();
$newRel=scalar($conn,"SELECT ruta_fisica FROM documentos WHERE id_documento=".$docId);
$existsV=is_file(STORAGE_VENCIDOS_PATH.'/'.$yyyy.'/'.$mm.'/'.$tipoId.'/'.$docId.'/'.basename($newRel));
$_POST = ['id_documento'=>$docId];
ob_start();
$m=$ref->getMethod('eliminar');
$m->setAccessible(true);
$m->invoke($controller);
$out2=ob_get_clean();
$newRel2=scalar($conn,"SELECT ruta_fisica FROM documentos WHERE id_documento=".$docId);
$existsE=is_file(STORAGE_ELIMINADOS_PATH.'/'.$yyyy.'/'.$mm.'/'.$tipoId.'/'.$docId.'/'.basename($newRel2));
$_POST = ['id_documento'=>$docId];
ob_start();
$m=$ref->getMethod('restaurar');
$m->setAccessible(true);
$m->invoke($controller);
$out3=ob_get_clean();
$newRel3=scalar($conn,"SELECT ruta_fisica FROM documentos WHERE id_documento=".$docId);
$existsR=is_file(STORAGE_DOCUMENTOS_PATH.'/'.$yyyy.'/'.$mm.'/'.$tipoId.'/'.$docId.'/'.basename($newRel3));
$estadoNom=scalar($conn,"SELECT e.nombre FROM documentos d JOIN documentos_estado e ON e.id_estado=d.id_estado WHERE d.id_documento=".$docId);
$hasAclTable = scalar($conn, "SHOW TABLES LIKE 'documentos_roles'");
$hasAclCol = scalar($conn, "SHOW COLUMNS FROM documentos LIKE 'es_publico'");
if ($hasAclTable && $hasAclCol) {
  q($conn, "UPDATE documentos SET es_publico=0 WHERE id_documento=".$docId);
  q($conn, "DELETE FROM documentos_roles WHERE id_documento=".$docId);
  q($conn, "INSERT INTO documentos_roles (id_documento, id_rol, created_by) VALUES (".$docId.", 2, 1)");
} else {
  q($conn, "UPDATE documentos_vinculacion SET visible_para='[2]' WHERE id_documento=".$docId);
}
q($conn, "UPDATE documentos SET id_estado=".$actId." WHERE id_documento=".$docId);
$_SESSION['user_data'] = ['rol_id'=>2,'nombre_rol'=>'Usuario'];
ob_start();
$m=$ref->getMethod('listar');
$m->setAccessible(true);
$m->invoke($controller);
$outList=ob_get_clean();
echo json_encode([
  'vencido'=>['ok'=>($existsV&&strpos($out1,'success')!==false),'ruta'=>$newRel],
  'eliminado'=>['ok'=>($existsE&&strpos($out2,'success')!==false),'ruta'=>$newRel2],
  'restaurado'=>['ok'=>($existsR&&strpos($out3,'success')!==false),'ruta'=>$newRel3,'estado'=>$estadoNom],
  'listado'=>['ok'=>(strpos($outList,'success')!==false && strpos($outList,(string)$docId)!==false)]
]);
