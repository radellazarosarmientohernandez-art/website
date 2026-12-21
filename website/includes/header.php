<?php
/**
 * Encabezado compartido: marca, título contextual y navegación según permisos.
 */
if (!function_exists("h")) { function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); } }
$paginaActiva=$paginaActiva??"catalogo"; $tituloCabecera=$tituloCabecera??""; $descripcionCabecera=$descripcionCabecera??"";
$autenticadoHeader=isset($_SESSION["usuario_id"],$_SESSION["usuario"]); $adminHeader=$autenticadoHeader&&(($_SESSION["rol"]??"")==="admin");
$mensajesHeader=0; $avisosHeader=0;
if($autenticadoHeader&&isset($conexion)){
 try{$consultaHeader=$conexion->prepare("SELECT COUNT(*) FROM mensajes WHERE destinatario_id=? AND leido=0");$consultaHeader->execute([(int)$_SESSION["usuario_id"]]);$mensajesHeader=(int)$consultaHeader->fetchColumn();}catch(Throwable $e){error_log("Contador de mensajes: ".$e->getMessage());}
 try{$consultaHeader=$conexion->prepare("SELECT COUNT(*) FROM mensajes_visitantes WHERE vendedor_id=? AND leido=0 AND contacto IS NOT NULL AND TRIM(contacto)<>''");$consultaHeader->execute([(int)$_SESSION["usuario_id"]]);$avisosHeader=(int)$consultaHeader->fetchColumn();}catch(Throwable $e){error_log("Contador de avisos: ".$e->getMessage());}
}
$totalActividadHeader=$mensajesHeader+$avisosHeader;
?>
<!-- Cabecera única reutilizada en las páginas públicas y privadas. -->
<header class="header"><div class="header-principal">
 <h2><a class="marca" href="<?= $autenticadoHeader ? "mi_cuenta.php" : "index.php" ?>"><span class="marca-texto"><span>Galantis Shop</span></span></a></h2>
 <nav class="header-usuario" aria-label="Acceso">
 <?php if(!$autenticadoHeader): ?>
 <a class="boton boton-cabecera boton-cabecera-secundario" href="login.php">Iniciar sesión</a>
 <a class="boton boton-cabecera" href="registro.php">Registrarse</a>
 <?php else: ?>
 <a class="boton boton-cabecera boton-cabecera-secundario" href="<?= $paginaActiva === "catalogo" ? "mi_cuenta.php" : "index.php" ?>"><?= $paginaActiva === "catalogo" ? "Mi cuenta" : "Catálogo" ?></a>
 <a class="boton boton-cabecera boton-cabecera-secundario" href="cerrar_sesion.php">Cerrar sesión</a>
 <?php endif; ?>
 </nav></div>
 <?php if($tituloCabecera!==""): ?><div class="header-introduccion"><span class="etiqueta">Galantis Shop · Comunidad</span><h1 class="catalogo-titulo"><?=h($tituloCabecera)?></h1><?php if($descripcionCabecera!==""): ?><p class="catalogo-descripcion"><?=h($descripcionCabecera)?></p><?php endif; ?></div><?php endif; ?>
</header>
<!-- Navegación del área privada. El catálogo permanece independiente. -->
<?php if($autenticadoHeader && $paginaActiva !== "catalogo"): ?>
<nav class="barra-navegacion" aria-label="Secciones de Mi cuenta"><div class="barra-navegacion-interior">
 <a class="enlace-navegacion <?=$paginaActiva==="perfil"?"activa":""?>" href="mi_cuenta.php?tab=perfil">Mi perfil</a>
 <a class="enlace-navegacion <?=$paginaActiva==="productos"?"activa":""?>" href="mi_cuenta.php?tab=productos">Mis productos</a>
 <a class="enlace-navegacion <?=$paginaActiva==="productos_interes"?"activa":""?>" href="mi_cuenta.php?tab=productos_interes">Productos de interés</a>
 <a class="enlace-navegacion <?=$paginaActiva==="personas_interesadas"?"activa":""?>" href="mi_cuenta.php?tab=personas_interesadas">Personas interesadas</a>
 <a class="enlace-navegacion <?=$paginaActiva==="mensajes"?"activa":""?>" href="mi_cuenta.php?tab=mensajes">Mensajes<?php if($totalActividadHeader>0): ?><span class="contador-nav"><?=$totalActividadHeader>99?"99+":$totalActividadHeader?></span><?php endif; ?></a>
 <?php if($adminHeader): ?><a class="enlace-navegacion <?=$paginaActiva==="usuarios"?"activa":""?>" href="admin_usuarios.php">Gestión de usuarios</a><?php endif; ?>
</div></nav>
<?php endif; ?>
