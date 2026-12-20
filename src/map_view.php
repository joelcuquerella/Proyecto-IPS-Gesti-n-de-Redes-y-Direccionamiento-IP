<?php
// The controller has already authenticated the session, loaded inventory and selected the map.
$labels=['free'=>'Sin registro','occupied'=>'Ocupada','reserved'=>'Protocolaria','conflict'=>'Conflicto'];
function grouped_count(int|string $number): string {return preg_replace('/\B(?=(\d{3})+(?!\d))/','.',(string)$number);}
?>
<?php if(!$networks): ?>
<section class="card"><h2>No hay subredes registradas</h2><p class="muted">El mapa utiliza las redes y las direcciones guardadas en el inventario.</p><?php if($write): ?><a class="button" href="?view=networks">Crear red</a><?php endif ?></section>
<?php elseif($selectedNetwork && $map): ?>
<section class="card map-controls">
<form method="get" class="map-form"><input type="hidden" name="view" value="map"><label>Subred<select name="network"><?php foreach($networks as $net): ?><option value="<?=h($net['id'])?>" <?=(string)$net['id']===(string)$selectedNetwork['id']?'selected':''?>><?=h($net['name'].' · '.$net['cidr'])?></option><?php endforeach ?></select></label><button>Ver mapa</button></form>
<form method="get" class="map-form"><input type="hidden" name="view" value="map"><input type="hidden" name="network" value="<?=h($selectedNetwork['id'])?>"><label>Ir a una dirección IP<input name="jump" placeholder="<?=h($map['start'])?>" maxlength="45" required></label><button>Buscar IP</button></form>
</section>
<section class="card map-summary">
<div class="map-heading"><div><p class="eyebrow"><?=h($selectedNetwork['name'])?> · IPv<?=h($mapNetwork['version'])?></p><h2 class="mono"><?=h($map['cidr'])?></h2></div><span class="map-badge"><?=h(grouped_count($map['total']))?> direcciones</span></div>
<div class="map-metrics">
<div class="map-stat"><span class="map-dot occupied"></span><small>Ocupadas</small><strong data-count="occupied"><?=h(grouped_count($map['occupied']))?></strong></div>
<div class="map-stat"><span class="map-dot free"></span><small>Sin registro</small><strong data-count="free"><?=h(grouped_count($map['free']))?></strong></div>
<div class="map-stat"><span class="map-dot reserved"></span><small>Protocolarias sin registro</small><strong data-count="reserved"><?=h(grouped_count($map['reserved']))?></strong></div>
<div class="map-stat"><span class="map-dot conflict"></span><small>Conflictos</small><strong data-count="conflict"><?=h(grouped_count($map['conflicts']))?></strong></div>
</div>
<div class="usage"><span>Ocupación registrada</span><strong><?=h($map['percent']>0 && $map['percent']<0.01?'< 0,01':number_format($map['percent'],2,',','.'))?> %</strong><progress aria-label="Ocupación registrada" max="100" value="<?=h($map['percent'])?>"></progress></div>
<p class="muted">Las IP sin registro no han sido verificadas mediante escaneo. En IPv4 se distinguen red y broadcast para prefijos /0–/30; /31 y /32 no tienen estas dos reservas. IPv6 no marca reservas de protocolo adicionales.</p>
</section>
<section class="card map-card"><div class="map-heading"><div><h2>Mapa de direcciones</h2><p class="muted mono"><?=h($map['start'])?> — <?=h($map['end'])?></p></div><span class="map-badge"><?=count($map['cells'])?> direcciones en esta vista</span></div>
<div class="map-legend"><?php foreach($labels as $key=>$label): ?><span><i class="map-dot <?=h($key)?>"></i><?=h($label)?></span><?php endforeach ?></div>
<div class="address-grid">
<?php foreach($map['cells'] as $cell):
    $state=$cell['state'];$device=$cell['device'];
    $description=$device?$device['name']:($cell['reservation']??$labels[$state]);
    if($state==='conflict') $description=$device['name'].' · '.$cell['reservation'];
    $target=null;
    if($write && $device) $target=href('devices',['edit'=>$device['id']]);
    elseif($write && $state==='free') $target=href('devices',['network_id'=>$selectedNetwork['id'],'ip'=>$cell['ip']]);
    $tag=$target?'a':'div';
?>
<<?=$tag?> class="address-cell <?=h($state)?>" <?php if($target):?>href="<?=h($target)?>"<?php endif ?> title="<?=h($labels[$state].' · '.$description)?>" data-state="<?=h($state)?>"><span class="address-ip mono"><?=h($cell['ip'])?></span><span class="address-detail"><?=h($description)?></span></<?=$tag?>>
<?php endforeach ?>
</div>
<div class="map-pagination"><?php if($map['previous']!==null): ?><a class="map-nav" href="<?=h(href('map',['network'=>$selectedNetwork['id'],'jump'=>$map['previous']]))?>">← Anterior</a><?php endif ?><a class="map-nav" href="<?=h(href('map',['network'=>$selectedNetwork['id']]))?>">Inicio de subred</a><?php if($map['next']!==null): ?><a class="map-nav" href="<?=h(href('map',['network'=>$selectedNetwork['id'],'jump'=>$map['next']]))?>">Siguiente →</a><?php endif ?></div>
<?php if($write): ?><p class="muted">Selecciona una dirección sin registro para crear un dispositivo o una registrada para editarlo.</p><?php endif ?>
</section>
<?php endif ?>
