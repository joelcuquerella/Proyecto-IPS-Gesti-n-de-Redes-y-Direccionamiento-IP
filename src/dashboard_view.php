<?php if(!$ready): ?>
<section class="card"><h2>Datos no disponibles</h2><p class="muted">Comprueba la conexión y el esquema de base de datos.</p></section>
<?php else:
    $stats=dashboard_stats($networks,$vlans,$devices);
    $top=array_slice($stats['usage'],0,8);
    $groups=array_slice($stats['groups'],0,8);
    $familyTotal=array_sum(array_column($stats['families'],'devices'));
?>
<div class="dash-kpis">
<?php foreach(['networks'=>'Redes','vlans'=>'VLAN','devices'=>'Dispositivos'] as $key=>$label): ?>
<a class="card dash-kpi" data-kind="<?=h($key)?>" href="<?=h(href($key))?>"><span><?=h($label)?></span><strong data-dashboard="<?=h($key)?>"><?=h(dash_count($stats[$key]))?></strong><small>Ver inventario →</small></a>
<?php endforeach ?>
<div class="card dash-kpi <?=$stats['conflicts']?'has-conflicts':''?>" data-kind="conflicts"><span>Conflictos IP</span><strong data-dashboard="conflicts"><?=h(dash_count($stats['conflicts']))?></strong><small><?=$stats['conflicts']?'Asignaciones en red/broadcast':'Sin conflictos de protocolo registrados'?></small></div>
</div>
<?php if(!$networks): ?>
<section class="card"><h2>Empieza a construir tu inventario</h2><p class="muted">Crea una subred y registra dispositivos para consultar las estadísticas de ocupación.</p><?php if($write): ?><a class="button" href="?view=networks">Crear red</a><?php endif ?></section>
<?php else: ?>
<div class="dash-grid">
<section class="card dash-usage"><div class="dash-title"><div><h2>Ocupación por subred</h2><p class="muted">Mayor porcentaje de direcciones registradas primero.</p></div><a href="?view=networks">Todas las redes →</a></div>
<div class="dash-table table-wrap"><table><thead><tr><th>Subred</th><th>Registradas / total</th><th>Ocupación</th></tr></thead><tbody>
<?php foreach($top as $n): ?><tr><td><a class="network-name" href="<?=h(href('map',['network'=>$n['id']]))?>"><?=h($n['name'])?></a><small class="mono"><?=h($n['cidr'])?> · <?=h($n['tag']!==null?'VLAN '.$n['tag']:'Sin VLAN')?></small><?php if($n['conflicts']): ?><span class="dash-warning"><?=h($n['conflicts'])?> conflicto(s)</span><?php endif ?></td><td class="dash-number"><?=h(dash_count($n['registered']))?> / <?=h(dash_count($n['total']))?></td><td><div class="dash-bar-head"><span><?=h(dash_percent($n['percent']))?></span></div><progress class="dash-progress" aria-label="Ocupación de <?=h($n['name'])?>" value="<?=h($n['percent'])?>" max="100"></progress></td></tr><?php endforeach ?>
</tbody></table></div><p class="muted dash-note">Se muestran hasta 8 redes. El porcentaje usa todas las direcciones del bloque e incluye registros conflictivos.</p>
</section>
<section class="card dash-family"><h2>Distribución por protocolo</h2><p class="muted">Dispositivos registrados por IPv4 e IPv6.</p>
<?php foreach($stats['families'] as $version=>$family): ?><div class="dash-dist"><div><strong>IPv<?=h($version)?></strong><span><?=h($family['devices'])?> dispositivo(s)</span></div><progress class="dash-progress family-<?=h($version)?>" aria-label="Dispositivos IPv<?=h($version)?>" max="<?=h(max(1,$familyTotal))?>" value="<?=h($family['devices'])?>"></progress><small><?=h($family['networks'])?> red(es) · <?=$familyTotal?h(dash_percent($family['devices']/$familyTotal*100)):'0 %'?></small></div><?php endforeach ?>
<div class="dash-divider"></div><div class="dash-empty"><span>Redes sin dispositivos</span><strong data-dashboard="empty"><?=h($stats['empty'])?> de <?=h($stats['networks'])?></strong><progress class="dash-progress neutral" value="<?=h($stats['empty'])?>" max="<?=h(max(1,$stats['networks']))?>" aria-label="Redes sin dispositivos"></progress></div>
</section>
<section class="card dash-vlans"><div class="dash-title"><div><h2>Dispositivos por VLAN</h2><p class="muted">Agrupados por la VLAN de su subred.</p></div><a href="?view=vlans">Ver VLAN →</a></div>
<?php foreach($groups as $g): ?><div class="vlan-chart-row"><div><strong><?=h($g['tag']!==null?'VLAN '.$g['tag'].' · '.$g['label']:$g['label'])?></strong><small><?=h($g['networks'])?> red(es)</small></div><progress aria-label="Dispositivos en <?=h($g['label'])?>" class="dash-progress" value="<?=h($g['devices'])?>" max="<?=h(max(1,$familyTotal))?>"></progress><strong><?=h($g['devices'])?></strong></div><?php endforeach ?>
<?php if(count($stats['groups'])>8): ?><p class="muted dash-note">Se muestran los 8 grupos con más dispositivos registrados.</p><?php endif ?>
</section>
</div><p class="muted dash-disclaimer">Estadísticas del inventario actual, no de un escaneo en vivo. Las direcciones sin registrar no se consideran verificadas como libres.</p>
<?php endif; endif ?>
