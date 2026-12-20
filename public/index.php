<?php
declare(strict_types=1);
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);
session_start();
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/inventory.php';
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function href(string $view, array $params = []): string { return '?' . http_build_query(['view'=>$view]+$params); }
$views = ['dashboard'=>'Resumen','networks'=>'Redes','vlans'=>'VLAN','devices'=>'Dispositivos','calculator'=>'Calculadora CIDR'];
$view = is_string($_GET['view'] ?? null) && isset($views[$_GET['view']]) ? $_GET['view'] : 'dashboard';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$networks = $vlans = $devices = [];
$ready = false;
try {
    $db = get_connection();
    $ready = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            throw new InvalidArgumentException('Solicitud no válida. Recarga la página.');
        }
        if (!in_array($view, ['networks','vlans','devices'], true)) throw new InvalidArgumentException('Operación no válida.');
        $db->beginTransaction();
        try {
            if (($_POST['action'] ?? '') === 'delete') delete_inventory($db,$view,positive_id($_POST['id'] ?? null));
            elseif (($_POST['action'] ?? '') === 'save') save_inventory($db,$view,$_POST);
            else throw new InvalidArgumentException('Operación no válida.');
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); throw $e; }
        $_SESSION['flash'] = 'Cambios guardados.';
        header('Location: '.href($view), true, 303); exit;
    }
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (PDOException $e) {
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
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filtered = $search === '' ? $items : array_filter($items, fn($item)=>stripos(implode(' ', array_map('strval',$item)),$search)!==false);
$calc = null; $calcError = '';
if ($view==='calculator' && isset($_GET['cidr'])) {
    try { if (!is_string($_GET['cidr'])) throw new InvalidArgumentException('CIDR no válido.'); $calc=parse_cidr($_GET['cidr']); }
    catch (InvalidArgumentException $e) { $calcError=$e->getMessage(); }
}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($views[$view])?> · Proyecto IPS</title><link rel="stylesheet" href="style.css"></head>
<body><aside><a class="brand" href="?view=dashboard"><span class="mark">IP</span><strong>Proyecto IPS<small>Gestión de infraestructura</small></strong></a><nav aria-label="Navegación"><?php foreach($views as $key=>$label): ?><a href="<?=h(href($key))?>" <?= $key===$view?'aria-current="page"':'' ?>><?=h($label)?></a><?php endforeach ?></nav><div class="foot">Entorno local · MIT</div></aside>
<main><header><div><p class="eyebrow">Inventario de red</p><h1><?=h($views[$view])?></h1></div><span class="status <?=$ready?'ok':''?>"><?=$ready?'● Base de datos conectada':'○ Sin conexión'?></span></header>
<?php if($error): ?><p role="alert" class="alert error"><?=h($error)?></p><?php endif ?>
<?php if($flash): ?><p role="status" class="alert"><?=h($flash)?></p><?php endif ?>
<?php if($view==='dashboard'): ?>
<div class="metrics"><?php foreach(['networks'=>count($networks),'vlans'=>count($vlans),'devices'=>count($devices)] as $key=>$total): ?><a class="card metric" href="<?=h(href($key))?>"><span><?=h($views[$key])?></span><strong><?=$ready?h($total):'—'?></strong><small>Ver inventario →</small></a><?php endforeach ?></div>
<section class="card"><h2>Redes registradas</h2><?php if (!$networks): ?><p class="muted">No hay redes registradas.</p><a class="button" href="?view=networks">Crear red</a><?php else: ?><div class="table-wrap"><table><thead><tr><th>Nombre</th><th>CIDR</th><th>VLAN</th></tr></thead><tbody><?php foreach($networks as $n): ?><tr><td><?=h($n['name'])?></td><td class="mono"><?=h($n['cidr'])?></td><td><?=h($n['tag']??'—')?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php elseif($view==='calculator'): ?>
<section class="card calculator"><h2>Calcula un bloque CIDR IPv4 o IPv6</h2><form method="get" class="fields"><input type="hidden" name="view" value="calculator"><label>Dirección y prefijo<input name="cidr" placeholder="192.0.2.15/24" required value="<?=h(is_string($_GET['cidr']??null)?$_GET['cidr']:'')?>"></label><button>Calcular</button></form>
<?php if($calcError): ?><p class="error alert"><?=h($calcError)?></p><?php endif ?>
<?php if($calc): ?><dl><dt>Bloque normalizado</dt><dd class="mono"><?=h($calc['cidr'])?></dd><dt>Primera dirección</dt><dd class="mono"><?=h(inet_ntop($calc['first']))?></dd><dt>Última dirección</dt><dd class="mono"><?=h(inet_ntop($calc['last']))?></dd><dt>Versión</dt><dd>IPv<?=h($calc['version'])?></dd><dt>Direcciones totales</dt><dd>2<sup><?=h($calc['host_bits'])?></sup><?= $calc['host_bits']<=30?' = '.h(2**$calc['host_bits']):'' ?></dd></dl><p class="muted">El rango incluye todas las direcciones del bloque, no solo las asignables.</p><?php endif ?></section>
<?php elseif($ready): ?>
<div class="split"><section class="card"><h2><?=empty($edit['id'])?'Añadir':'Editar'?> registro</h2><form method="post" class="fields"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h($edit['id']??'')?>"><label>Nombre<input name="name" required maxlength="120" value="<?=h($edit['name']??'')?>"></label>
<?php if($view==='vlans'): ?><label>Etiqueta VLAN<input name="tag" type="number" min="1" max="4094" required value="<?=h($edit['tag']??'')?>"></label>
<?php elseif($view==='networks'): ?><label>Bloque CIDR<input name="cidr" placeholder="192.0.2.0/24" required maxlength="43" value="<?=h($edit['cidr']??'')?>"></label><label>VLAN<select name="vlan_id"><option value="">Sin VLAN</option><?php foreach($vlans as $v): ?><option value="<?=h($v['id'])?>" <?=(string)$v['id']===(string)($edit['vlan_id']??'')?'selected':''?>><?=h($v['tag'].' · '.$v['name'])?></option><?php endforeach ?></select></label>
<?php else: ?><label>Dirección IP<input name="ip" required maxlength="45" value="<?=h($edit['ip']??'')?>"></label><label>Red<select name="network_id" required><option value="">Selecciona una red</option><?php foreach($networks as $n): ?><option value="<?=h($n['id'])?>" <?=(string)$n['id']===(string)($edit['network_id']??'')?'selected':''?>><?=h($n['name'].' · '.$n['cidr'])?></option><?php endforeach ?></select></label><label>Notas<textarea name="notes" maxlength="500"><?=h($edit['notes']??'')?></textarea></label><?php if(!$networks): ?><p class="muted">Crea una red antes de registrar dispositivos.</p><?php endif ?>
<?php endif ?><button>Guardar</button><?php if($edit): ?><a href="<?=h(href($view))?>">Cancelar</a><?php endif ?></form></section>
<section class="card"><div class="section-title"><h2>Registros <span class="count"><?=count($filtered)?></span></h2><form method="get"><input type="hidden" name="view" value="<?=h($view)?>"><label class="sr-only" for="search">Buscar</label><input id="search" name="q" placeholder="Buscar..." value="<?=h($search)?>"></form></div>
<div class="table-wrap"><table><thead><tr><th>Nombre</th><th><?=$view==='vlans'?'Etiqueta':($view==='networks'?'CIDR':'IP')?></th><?php if($view!=='vlans'): ?><th><?=$view==='networks'?'VLAN':'Red'?></th><?php endif ?><th>Acciones</th></tr></thead><tbody><?php foreach($filtered as $item): ?><tr><td><?=h($item['name'])?></td><td class="mono"><?=h($view==='vlans'?$item['tag']:($view==='networks'?$item['cidr']:$item['ip']))?></td><?php if($view!=='vlans'): ?><td><?=h($view==='networks'?($item['tag']??'—'):$item['network_name'])?></td><?php endif ?><td><div class="actions"><a href="<?=h(href($view,['edit'=>$item['id']]))?>">Editar</a><form method="post" onsubmit="return confirm('¿Eliminar este registro?')"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=h($item['id'])?>"><button class="danger">Eliminar</button></form></div></td></tr><?php endforeach ?></tbody></table></div><?php if(!$filtered): ?><p class="muted">No se encontraron registros.</p><?php endif ?></section></div>
<?php endif ?></main></body></html>
