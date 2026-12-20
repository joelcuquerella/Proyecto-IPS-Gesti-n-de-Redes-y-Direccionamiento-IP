<?php
$topologyData = [
    'vlans'=>array_map(fn($v)=>['id'=>(string)$v['id'],'tag'=>(string)$v['tag'],'name'=>$v['name']],$vlans),
    'networks'=>array_map(fn($n)=>['id'=>(string)$n['id'],'vlanId'=>$n['vlan_id']===null?null:(string)$n['vlan_id'],'name'=>$n['name'],'cidr'=>$n['cidr']],$networks),
    'devices'=>array_map(fn($d)=>['id'=>(string)$d['id'],'networkId'=>(string)$d['network_id'],'name'=>$d['name'],'ip'=>$d['ip']],$devices),
];
?>
<section class="card topology-panel" id="topology-panel" data-language="es">
    <div id="topology-data" hidden><?=h(json_encode($topologyData, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR))?></div>
    <div id="topology-app"></div>
    <noscript>Activa JavaScript para explorar la topología.</noscript>
</section>
