<?php
/**
 * Encabezado compartido: marca, título contextual y navegación según permisos.
 */
if (!function_exists("h")) { function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); } }
$paginaActiva=$paginaActiva??"catalogo"; $tituloCabecera=$tituloCabecera??""; $descripcionCabecera=$descripcionCabecera??"";
$autenticadoHeader=isset($_SESSION["usuario_id"],$_SESSION["usuario"]); $adminHeader=$autenticadoHeader&&(($_SESSION["rol"]??"")==="admin");
$mensajesHeader=0; $avisosHeader=0;
if($autenticadoHeader&&isset($conexion)){
 try{$q=$conexion->prepare("SELECT COUNT(*) FROM mensajes WHERE destinatario_id=? AND leido=0");$q->execute([(int)$_SESSION["usuario_id"]]);$mensajesHeader=(int)$q->fetchColumn();}catch(Throwable $e){error_log("Contador de mensajes: ".$e->getMessage());}
 try{$q=$conexion->prepare("SELECT COUNT(*) FROM mensajes_visitantes WHERE vendedor_id=? AND leido=0 AND contacto IS NOT NULL AND TRIM(contacto)<>''");$q->execute([(int)$_SESSION["usuario_id"]]);$avisosHeader=(int)$q->fetchColumn();}catch(Throwable $e){error_log("Contador de avisos: ".$e->getMessage());}
}
$totalActividadHeader=$mensajesHeader+$avisosHeader;
?>
<!-- Cabecera única reutilizada en las páginas públicas y privadas. -->
<header class="header"><div class="header-principal">
 <h2><a class="marca" href="<?= $autenticadoHeader ? "mi_cuenta.php" : "index.php" ?>"><span class="marca-texto"><span>Galantis Shop</span></span></a></h2>
 <nav class="header-usuario" aria-label="Acceso">
 <?php if(!$autenticadoHeader): ?><a class="boton boton-cabecera boton-cabecera-secundario" href="login.php">Iniciar sesión</a><a class="boton boton-cabecera" href="registro.php">Registrarse</a><?php endif; ?>
 </nav></div>
 <?php if($tituloCabecera!==""): ?><div class="header-introduccion"><span class="etiqueta">Galantis Shop · Comunidad</span><h1 class="catalogo-titulo"><?=h($tituloCabecera)?></h1><?php if($descripcionCabecera!==""): ?><p class="catalogo-descripcion"><?=h($descripcionCabecera)?></p><?php endif; ?></div><?php endif; ?>
</header>
<!-- Navegación principal: el catálogo y el área personal son páginas independientes. -->
<nav class="barra-navegacion" aria-label="Navegación principal"><div class="barra-navegacion-interior">
 <?php if($autenticadoHeader): ?>
 <a class="enlace-navegacion <?=in_array($paginaActiva,["perfil","productos","productos_interes","mensajes","usuarios"],true)?"activa":""?>" href="mi_cuenta.php">Mi cuenta<?php if($totalActividadHeader>0): ?><span class="contador-nav"><?=$totalActividadHeader>99?"99+":$totalActividadHeader?></span><?php endif; ?></a>
 <a class="enlace-navegacion <?=$paginaActiva==="catalogo"?"activa":""?>" href="index.php">Catálogo</a>
 <a class="enlace-navegacion enlace-salir" href="cerrar_sesion.php">Cerrar sesión</a>
 <?php else: ?>
 <a class="enlace-navegacion <?=$paginaActiva==="catalogo"?"activa":""?>" href="index.php">Catálogo</a>
 <?php endif; ?>
</div></nav>
