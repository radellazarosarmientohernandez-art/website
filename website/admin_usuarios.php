<?php
session_start(); require_once "conexion.php";
if (!isset($_SESSION["usuario_id"]) || ($_SESSION["rol"] ?? "") !== "admin") { http_response_code(403); exit("Acceso restringido."); }
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,"UTF-8");}
function inicialUsuario($usuario) {
 $usuario=(string)$usuario;
 if($usuario==="") return "?";
 $inicial=function_exists("mb_substr")?mb_substr($usuario,0,1,"UTF-8"):substr($usuario,0,1);
 return function_exists("mb_strtoupper")?mb_strtoupper($inicial,"UTF-8"):strtoupper($inicial);
}
$mensajesNoLeidos=0;
try {
 $qNoLeidos=$conexion->prepare("SELECT COUNT(*) FROM mensajes WHERE destinatario_id=? AND leido=0");
 $qNoLeidos->execute([(int)$_SESSION["usuario_id"]]);
 $mensajesNoLeidos=(int)$qNoLeidos->fetchColumn();
} catch (Throwable $e) {
 error_log("No se pudo consultar el contador de mensajes: ".$e->getMessage());
}
if (empty($_SESSION["csrf_token"])) $_SESSION["csrf_token"]=bin2hex(random_bytes(32));
$error=""; $mensaje="";
if ($_SERVER["REQUEST_METHOD"]==="POST") {
 if (!hash_equals($_SESSION["csrf_token"],$_POST["csrf_token"]??"")) {http_response_code(403);exit("Formulario caducado.");}
 $ids=array_values(array_unique(array_filter(array_map("intval",$_POST["usuarios_ids"]??[]),fn($v)=>$v>0)));
 if(!$ids)$error="Selecciona al menos un usuario.";
 elseif(in_array((int)$_SESSION["usuario_id"],$ids,true))$error="No puedes eliminar tu propia cuenta.";
 else{
  $marks=implode(",",array_fill(0,count($ids),"?"));$q=$conexion->prepare("SELECT id,rol,foto_perfil FROM usuarios WHERE id IN ($marks)");$q->execute($ids);$seleccion=$q->fetchAll(PDO::FETCH_ASSOC);
  if(count($seleccion)!==count($ids)||count(array_filter($seleccion,fn($u)=>$u["rol"]==="admin"))>0)$error="Solo se pueden eliminar cuentas de miembros. Las cuentas administrativas están protegidas.";
  else{
   $q=$conexion->prepare("SELECT ci.imagen FROM contenido_imagenes ci INNER JOIN contenido c ON c.id=ci.contenido_id WHERE c.usuario_id IN ($marks)");$q->execute($ids);$archivos=$q->fetchAll(PDO::FETCH_COLUMN);$fotos=array_filter(array_column($seleccion,"foto_perfil"));
   try{$conexion->beginTransaction();$q=$conexion->prepare("DELETE FROM contenido WHERE usuario_id IN ($marks)");$q->execute($ids);$q=$conexion->prepare("DELETE FROM usuarios WHERE id IN ($marks) AND rol='miembro'");$q->execute($ids);if($q->rowCount()!==count($ids))throw new RuntimeException("La selección cambió durante la eliminación.");$conexion->commit();
    foreach(array_unique($archivos) as $f){$q=$conexion->prepare("SELECT COUNT(*) FROM contenido_imagenes WHERE imagen=?");$q->execute([$f]);if((int)$q->fetchColumn()===0){$ruta=__DIR__."/uploads/".basename($f);if(is_file($ruta))unlink($ruta);}}
    foreach($fotos as $f){$ruta=__DIR__."/uploads/perfiles/".basename($f);if(is_file($ruta))unlink($ruta);}
    $mensaje=count($ids)." usuario(s) y sus productos se eliminaron correctamente.";
   }catch(Throwable $e){if($conexion->inTransaction())$conexion->rollBack();error_log($e->getMessage());$error="No se pudieron eliminar los usuarios seleccionados.";}
  }
 }
}
$q=$conexion->query("SELECT u.id,u.usuario,u.nombre_completo,u.correo,u.telefono,u.rol,COUNT(c.id) AS productos FROM usuarios u LEFT JOIN contenido c ON c.usuario_id=u.id GROUP BY u.id ORDER BY u.id DESC");
$usuarios=$q->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Usuarios - Galantis Shop</title><link rel="stylesheet" href="styles/estilos.css?v=<?= filemtime(__DIR__ . "/styles/estilos.css") ?>"></head><body class="cuenta-body">
<header class="header"><div class="header-principal"><h2><a class="marca" href="index.php"><span class="marca-texto"><span>Galantis Shop</span></span></a></h2><nav class="header-usuario"><span class="sesion-identidad"><span class="usuario-sesion"><span class="usuario-avatar"><?=h(inicialUsuario($_SESSION["usuario"]))?></span><span><strong><?=h($_SESSION["usuario"])?></strong><small>Administrador</small></span></span></span><a class="boton boton-cabecera boton-cabecera-secundario" href="mi_cuenta.php">Mi cuenta</a><a class="boton boton-cabecera boton-cabecera-secundario boton-mensajes" href="mi_cuenta.php?tab=mensajes"><span class="icono-mensajes" aria-hidden="true">✉</span> Mensajes<?php if($mensajesNoLeidos>0):?><span class="contador-notificaciones"><?=$mensajesNoLeidos>99?"99+":$mensajesNoLeidos?></span><?php endif;?></a><a class="logout" href="cerrar_sesion.php">Cerrar sesión</a></nav></div><span class="etiqueta">Administración</span><h1 class="catalogo-titulo">Usuarios registrados</h1><p class="catalogo-descripcion">Administra las cuentas de miembros y sus productos publicados.</p></header>
<main class="pagina"><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><?php if($mensaje):?><div class="mensaje-exito"><?=h($mensaje)?></div><?php endif;?>
<div class="panel-formulario"><form method="post" class="form-seleccion-multiple" onsubmit="return confirm('Se eliminarán los usuarios seleccionados y todos sus productos e imágenes asociadas. ¿Continuar?');"><input type="hidden" name="csrf_token" value="<?=h($_SESSION["csrf_token"])?>"><div class="acciones-seleccion"><label><input type="checkbox" id="seleccionar-todos-usuarios"> Seleccionar todos los miembros</label><button class="boton boton-peligro" type="submit">Eliminar seleccionados</button></div><div class="tabla-responsive"><table class="tabla-usuarios"><thead><tr><th>Seleccionar</th><th>Usuario</th><th>Nombre</th><th>Contacto</th><th>Productos</th></tr></thead><tbody>
<?php foreach($usuarios as $u):?><tr><td><?php if($u["rol"]==="miembro"):?><input type="checkbox" name="usuarios_ids[]" value="<?=(int)$u["id"]?>" aria-label="Seleccionar <?=h($u["usuario"])?>"><?php else:?><span class="etiqueta">Protegido</span><?php endif;?></td><td><strong><a href="vendedor.php?id=<?=(int)$u["id"]?>"><?=h($u["usuario"])?></a></strong><small><?=h($u["rol"])?></small></td><td><?=h($u["nombre_completo"])?></td><td><?=h($u["correo"])?><br><?=h($u["telefono"])?></td><td><a href="index.php?vendedor=<?=rawurlencode($u["usuario"])?>"><?= (int)$u["productos"] ?> producto(s)</a></td></tr><?php endforeach;?>
</tbody></table></div></form><script>document.getElementById("seleccionar-todos-usuarios")?.addEventListener("change",function(){document.querySelectorAll('input[name="usuarios_ids[]"]').forEach(c=>c.checked=this.checked);});</script><p class="ayuda-formulario">Las cuentas de administrador y tu propia cuenta están protegidas y no se pueden eliminar desde este panel.</p></div></main><footer class="site-footer"><span>&copy; <?= date("Y") ?> Galantis Shop</span><span>Autor: Radel Lázaro Sarmiento Hernández</span></footer></body></html>