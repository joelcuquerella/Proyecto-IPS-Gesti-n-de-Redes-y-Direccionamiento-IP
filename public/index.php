<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/auth.php';
security_headers(); start_session();
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/inventory.php';
require_once __DIR__ . '/../src/csv.php';
require_once __DIR__ . '/../src/map.php';
require_once __DIR__ . '/../src/dashboard.php';
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function href(string $view, array $params = []): string { return '?' . http_build_query(['view'=>$view]+$params); }
$views = ['dashboard'=>'Resumen','networks'=>'Redes','vlans'=>'VLAN','devices'=>'Dispositivos','map'=>'Mapa de subredes','topology'=>'Topología','calculator'=>'Calculadora CIDR'];
$view = is_string($_GET['view'] ?? null) && isset($views[$_GET['view']]) ? $_GET['view'] : 'dashboard';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$networks = $vlans = $devices = [];
$ready = false;
try {
    $db = get_connection();
    $user = current_user($db);
    if(!$user){header('Location: /login.php',true,302);exit;}
    $write=can_write($user);
    $ready = true;
    if(isset($_GET['export']) && in_array($view,['networks','vlans','devices'],true)){
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$view.'.csv"');
        export_csv($db,$view,fopen('php://output','w'));exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$write) {http_response_code(403);throw new InvalidArgumentException('No tienes permiso para modificar el inventario.');}
        if (!csrf_valid()) {
            http_response_code(403);
            throw new InvalidArgumentException('Solicitud no válida. Recarga la página.');
        }
        if (!in_array($view, ['networks','vlans','devices'], true)) throw new InvalidArgumentException('Operación no válida.');
        $db->beginTransaction();
        try {
            if (($_POST['action'] ?? '') === 'delete') delete_inventory($db,$view,positive_id($_POST['id'] ?? null));
            elseif (($_POST['action'] ?? '') === 'save') save_inventory($db,$view,$_POST);
            elseif(($_POST['action']??'')==='import') {
                $upload=$_FILES['csv']??null;
                if(!$upload || $upload['error']!==UPLOAD_ERR_OK || $upload['size']>1000000 || !is_uploaded_file($upload['tmp_name'])) throw new InvalidArgumentException('Selecciona un CSV de hasta 1 MB.');
                $in=fopen($upload['tmp_name'],'r');
                try {import_csv($db,$view,$in);} finally {fclose($in);}
            } else throw new InvalidArgumentException('Operación no válida.');
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); throw $e; }
        $_SESSION['flash'] = 'Cambios guardados.';
        header('Location: '.href($view), true, 303); exit;
    }
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (PDOException $e) {
    if(!isset($user)){http_response_code(503);header('Content-Type: text/plain; charset=utf-8');exit('Servicio no disponible. Comprueba la instalación.');}
    $error = $ready ? 'No se pudo guardar: comprueba duplicados, relaciones y conexión.' : 'Base de datos no disponible. Revisa la configuración de instalación.';
}
if ($ready) {
    try {
        $vlans = rows($db, 'SELECT * FROM vlans ORDER BY tag');
        $networks = rows($db, 'SELECT n.*, v.tag FROM networks n LEFT JOIN vlans v ON v.id=n.vlan_id ORDER BY n.name');
        $devices = rows($db, 'SELECT d.*, n.name AS network_name FROM devices d JOIN networks n ON n.id=d.network_id ORDER BY d.name');
    } catch (PDOException $e) { $ready=false; $error='No se pudo cargar el inventario. Comprueba el esquema y la conexión.'; }
}
$items = match($view) {'networks'=>$networks,'vlans'=>$vlans,'devices'=>$devices,default=>[]};
$edit = [];
if (isset($_GET['edit'])) {
    foreach ($items as $item) if ((string)$item['id'] === $_GET['edit']) $edit=$item;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save' && $error) {
    $edit = array_filter($_POST,'is_scalar');
}
if($view==='devices' && $write && !$edit && $_SERVER['REQUEST_METHOD']==='GET' && is_string($_GET['network_id']??null) && is_string($_GET['ip']??null)){
    foreach($networks as $net){
        if((string)$net['id']!==$_GET['network_id']) continue;
        try{
            $prefill=canonical_ip($_GET['ip']);
            if(contains_ip(parse_cidr($net['cidr']),$prefill)) $edit=['network_id'=>$net['id'],'ip'=>$prefill];
        }catch(InvalidArgumentException $ignored){}
        break;
    }
}
$selectedNetwork=null;$map=null;$mapNetwork=null;
if($ready && $view==='map' && $networks){
    $requested=is_string($_GET['network']??null)?$_GET['network']:null;
    foreach($networks as $net) if((string)$net['id']===$requested) $selectedNetwork=$net;
    if(!$selectedNetwork) $selectedNetwork=$networks[0];
    $mapNetwork=parse_cidr($selectedNetwork['cidr']);
    $networkDevices=array_filter($devices,fn($d)=>(int)$d['network_id']===(int)$selectedNetwork['id']);
    try{
        if(isset($_GET['jump']) && !is_string($_GET['jump'])) throw new InvalidArgumentException('Dirección no válida.');
        $map=subnet_map($mapNetwork,$networkDevices,$_GET['jump']??null);
    }catch(InvalidArgumentException $e){$error=$e->getMessage();$map=subnet_map($mapNetwork,$networkDevices);}
}
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filtered = $search === '' ? $items : array_filter($items, fn($item)=>stripos(implode(' ', array_map('strval',$item)),$search)!==false);
$calc = null; $calcError = '';
if ($view==='calculator' && isset($_GET['cidr'])) {
    try { if (!is_string($_GET['cidr'])) throw new InvalidArgumentException('CIDR no válido.'); $calc=parse_cidr($_GET['cidr']); }
    catch (InvalidArgumentException $e) { $calcError=$e->getMessage(); }
}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($views[$view])?> · Proyecto IPS</title><link rel="stylesheet" href="style.css?v=2"><script src="theme.js?v=2" defer></script><script src="app.js" defer></script><?php if($view==='topology'): ?><link rel="stylesheet" href="topology.css"><script src="topology.js" defer></script><?php endif ?></head>
<body class="app-shell"><a class="skip-link" href="#main-content">Saltar al contenido</a>
<aside class="sidebar"><a class="brand" href="?view=dashboard"><span class="mark" aria-hidden="true">IP</span><strong>Proyecto IPS<small>Gestión de infraestructura</small></strong></a>
<nav class="sidebar-nav" aria-label="Navegación">
<?php $navIcons=['dashboard'=>'▦','networks'=>'⌘','vlans'=>'▤','devices'=>'▣','map'=>'▧','topology'=>'⌬','calculator'=>'∑']; foreach($views as $key=>$label): ?><a href="<?=h(href($key))?>" <?= $key===$view?'aria-current="page"':'' ?>><span class="nav-icon" aria-hidden="true"><?=h($navIcons[$key])?></span><span><?=h($label)?></span></a><?php endforeach ?>
</nav>
<div class="sidebar-foot"><div class="profile"><span class="avatar" aria-hidden="true"><?=h(strtoupper(substr($user['username'],0,1)))?></span><div><strong><?=h($user['username'])?></strong><small><?=$write?'Administrador':'Solo lectura'?></small></div></div><form action="/login.php" method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button class="logout">Cerrar sesión <span aria-hidden="true">↗</span></button></form></div>
</aside>
<main id="main-content"><header class="page-header"><div class="page-title"><p class="eyebrow">Inventario de red</p><h1><?=h($views[$view])?></h1></div><div class="top-actions"><span class="status <?=$ready?'ok':''?>"><span class="status-dot" aria-hidden="true"></span><?=$ready?'Base de datos conectada':'Sin conexión'?></span><button type="button" class="theme-toggle" data-theme-toggle aria-pressed="false"><span data-theme-icon aria-hidden="true">☀</span><span data-theme-label>Modo claro</span></button></div></header>
<?php if($error): ?><p role="alert" class="alert error"><?=h($error)?></p><?php endif ?>
<?php if($flash): ?><p role="status" class="alert"><?=h($flash)?></p><?php endif ?>
<?php if($view==='dashboard'): ?>
<?php require __DIR__.'/../src/dashboard_view.php'; ?>
<?php elseif($view==='map' && $ready): ?>
<?php require __DIR__.'/../src/map_view.php'; ?>
<?php elseif($view==='topology'): ?>
<?php if($ready): require __DIR__.'/../src/topology_view.php'; else: ?><section class="card">Inventario no disponible.</section><?php endif ?>
<?php elseif($view==='calculator'): ?>
<section class="card calculator"><h2>Calcula un bloque CIDR IPv4 o IPv6</h2><form method="get" class="fields"><input type="hidden" name="view" value="calculator"><label>Dirección y prefijo<input name="cidr" placeholder="192.0.2.15/24" required value="<?=h(is_string($_GET['cidr']??null)?$_GET['cidr']:'')?>"></label><button>Calcular</button></form>
<?php if($calcError): ?><p class="error alert"><?=h($calcError)?></p><?php endif ?>
<?php if($calc): ?><dl><dt>Bloque normalizado</dt><dd class="mono"><?=h($calc['cidr'])?></dd><dt>Primera dirección</dt><dd class="mono"><?=h(inet_ntop($calc['first']))?></dd><dt>Última dirección</dt><dd class="mono"><?=h(inet_ntop($calc['last']))?></dd><dt>Versión</dt><dd>IPv<?=h($calc['version'])?></dd><dt>Direcciones totales</dt><dd>2<sup><?=h($calc['host_bits'])?></sup><?= $calc['host_bits']<=30?' = '.h(2**$calc['host_bits']):'' ?></dd></dl><p class="muted">El rango incluye todas las direcciones del bloque, no solo las asignables.</p><?php endif ?></section>
<?php elseif($ready): ?>
<div class="<?=$write?'split':''?>"><?php if($write): ?><section class="card form-card"><h2><?=empty($edit['id'])?'Añadir':'Editar'?> registro</h2><form method="post" class="fields"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h($edit['id']??'')?>"><label>Nombre<input name="name" required maxlength="120" value="<?=h($edit['name']??'')?>"></label>
<?php if($view==='vlans'): ?><label>Etiqueta VLAN<input name="tag" type="number" min="1" max="4094" required value="<?=h($edit['tag']??'')?>"></label>
<?php elseif($view==='networks'): ?><label>Bloque CIDR<input name="cidr" placeholder="192.0.2.0/24" required maxlength="43" value="<?=h($edit['cidr']??'')?>"></label><label>VLAN<select name="vlan_id"><option value="">Sin VLAN</option><?php foreach($vlans as $v): ?><option value="<?=h($v['id'])?>" <?=(string)$v['id']===(string)($edit['vlan_id']??'')?'selected':''?>><?=h($v['tag'].' · '.$v['name'])?></option><?php endforeach ?></select></label>
<?php else: ?><label>Dirección IP<input name="ip" required maxlength="45" value="<?=h($edit['ip']??'')?>"></label><label>Red<select name="network_id" required><option value="">Selecciona una red</option><?php foreach($networks as $n): ?><option value="<?=h($n['id'])?>" <?=(string)$n['id']===(string)($edit['network_id']??'')?'selected':''?>><?=h($n['name'].' · '.$n['cidr'])?></option><?php endforeach ?></select></label><label>Notas<textarea name="notes" maxlength="500"><?=h($edit['notes']??'')?></textarea></label><?php if(!$networks): ?><p class="muted">Crea una red antes de registrar dispositivos.</p><?php endif ?>
<?php endif ?><button>Guardar</button><?php if($edit): ?><a href="<?=h(href($view))?>">Cancelar</a><?php endif ?></form><hr><h2>Importar CSV</h2><form method="post" enctype="multipart/form-data" class="fields"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="import"><label>Archivo CSV<input type="file" name="csv" accept=".csv,text/csv" required></label><small class="muted">Columnas: <?=h(implode(', ',csv_columns($view)))?>. Hasta 1 MB y 1.000 filas; solo altas.</small><button class="secondary-button">Importar</button></form></section><?php endif ?>
<section class="card inventory-card"><div class="section-title"><h2>Registros <span class="count"><?=count($filtered)?></span></h2><a class="secondary-button" href="<?=h(href($view,['export'=>1]))?>">Exportar CSV <span aria-hidden="true">↓</span></a><form method="get"><input type="hidden" name="view" value="<?=h($view)?>"><label class="sr-only" for="search">Buscar</label><input id="search" type="search" name="q" placeholder="Buscar registros…" value="<?=h($search)?>"></form></div>
<div class="table-wrap"><table><thead><tr><th>Nombre</th><th><?=$view==='vlans'?'Etiqueta':($view==='networks'?'CIDR':'IP')?></th><?php if($view!=='vlans'): ?><th><?=$view==='networks'?'VLAN':'Red'?></th><?php endif ?><?php if($write): ?><th>Acciones</th><?php endif ?></tr></thead><tbody><?php foreach($filtered as $item): ?><tr><td><?=h($item['name'])?></td><td class="mono"><?php if($view==='networks'): ?><a href="<?=h(href('map',['network'=>$item['id']]))?>"><?=h($item['cidr'])?></a><?php else: ?><?=h($view==='vlans'?$item['tag']:$item['ip'])?><?php endif ?></td><?php if($view!=='vlans'): ?><td><?=h($view==='networks'?($item['tag']??'—'):$item['network_name'])?></td><?php endif ?><?php if($write): ?><td><div class="actions"><a href="<?=h(href($view,['edit'=>$item['id']]))?>">Editar</a><form method="post" data-confirm-delete><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=h($item['id'])?>"><button class="danger">Eliminar</button></form></div></td><?php endif ?></tr><?php endforeach ?></tbody></table></div><?php if(!$filtered): ?><p class="muted">No se encontraron registros.</p><?php endif ?></section></div>
<?php endif ?></main></body></html>
