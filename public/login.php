<?php
declare(strict_types=1);
require_once __DIR__.'/../src/db.php';
require_once __DIR__.'/../src/auth.php';
security_headers();start_session();
$error='';
try {
    $db=get_connection();
    if($_SERVER['REQUEST_METHOD']==='POST') {
        if(!csrf_valid()) {http_response_code(403);$error='Solicitud no válida. Recarga la página.';}
        elseif(($_POST['action']??'')==='logout') {clear_auth();header('Location: /login.php',true,303);exit;}
        elseif(is_string($_POST['username']??null)&&is_string($_POST['password']??null)&&login_user($db,trim($_POST['username']),$_POST['password'])) {header('Location: /index.php',true,303);exit;}
        else {$error='No se pudo iniciar sesión. Revisa las credenciales o inténtalo más tarde.';}
    }
    elseif(current_user($db)){header('Location: /index.php',true,302);exit;}
} catch(PDOException $e){http_response_code(503);$error='Servicio no disponible. Comprueba la instalación y ejecuta el asistente de configuración.';}
function escape(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Acceso · Proyecto IPS</title><link rel="stylesheet" href="style.css?v=2"><script src="theme.js?v=2" defer></script></head><body class="login-layout"><main class="login-frame"><div class="login-side"><div class="brand login-brand"><span class="mark" aria-hidden="true">IP</span><strong>Proyecto IPS<small>Gestión de infraestructura</small></strong></div><div class="login-diagram" aria-hidden="true"><div class="diagram-node primary">IPAM</div><div class="diagram-branch"><div class="diagram-node">IPv4</div><div class="diagram-node">IPv6</div></div><div class="diagram-bottom"><span>VLAN</span><span>CIDR</span><span>Hosts</span></div></div><div class="login-side-caption">Inventario de redes, direcciones IP y dispositivos</div></div><section class="card login"><div class="login-tools"><button type="button" class="theme-toggle" data-theme-toggle aria-pressed="false"><span data-theme-icon aria-hidden="true">☀</span><span data-theme-label>Modo claro</span></button></div><h1>Iniciar sesión</h1><p class="muted">Accede con tu cuenta del inventario.</p><?php if($error):?><p class="alert error" role="alert"><?=escape($error)?></p><?php endif?><form method="post" class="fields"><input type="hidden" name="csrf" value="<?=escape($_SESSION['csrf'])?>"><label>Usuario<input name="username" autocomplete="username" maxlength="80" required></label><label>Contraseña<input name="password" type="password" autocomplete="current-password" maxlength="72" required></label><button>Entrar</button></form></section></main></body></html>
