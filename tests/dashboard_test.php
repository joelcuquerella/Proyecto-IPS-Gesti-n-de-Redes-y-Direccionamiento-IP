<?php
declare(strict_types=1);
require_once __DIR__.'/../src/dashboard.php';
function expect(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
$vlans=[['id'=>1,'tag'=>10,'name'=>'Staff'],['id'=>2,'tag'=>20,'name'=>'Empty VLAN']];
$nets=[
    ['id'=>1,'name'=>'Lab','cidr'=>'192.0.2.0/30','vlan_id'=>1,'tag'=>10],
    ['id'=>2,'name'=>'IPv6','cidr'=>'2001:db8::/64','vlan_id'=>null,'tag'=>null],
    ['id'=>3,'name'=>'Empty','cidr'=>'198.51.100.0/24','vlan_id'=>1,'tag'=>10]
];
$devices=[
    ['id'=>1,'name'=>'Host','ip'=>'192.0.2.1','network_id'=>1],
    ['id'=>2,'name'=>'Reserved','ip'=>'192.0.2.0','network_id'=>1],
    ['id'=>3,'name'=>'V6 Host','ip'=>'2001:db8::1','network_id'=>2]
];
$s=dashboard_stats($nets,$vlans,$devices);
expect($s['networks']===3 && $s['vlans']===2 && $s['devices']===3 && $s['conflicts']===1 && $s['empty']===1,'Summary totals');
expect($s['families'][4]===['networks'=>2,'devices'=>2] && $s['families'][6]===['networks'=>1,'devices'=>1],'Family counts');
expect($s['groups'][0]['tag']===10 && $s['groups'][0]['devices']===2 && $s['groups'][0]['networks']===2,'VLAN grouped');
expect($s['groups'][1]['id']===0 && $s['groups'][1]['devices']===1,'Unassigned VLAN bucket');
expect($s['groups'][2]['tag']===20 && $s['groups'][2]['devices']===0,'Empty VLAN retained');
expect($s['usage'][0]['name']==='Lab' && (float)$s['usage'][0]['percent']===50.0,'Order by utilization');
expect($s['usage'][1]['total']==='18446744073709551616','Exact IPv6 capacity');
expect(dash_percent($s['usage'][1]['percent'])==='< 0,01 %','Tiny positive percentages');
$empty=dashboard_stats([],[],[]);
expect($empty['networks']===0 && $empty['devices']===0 && $empty['conflicts']===0 && $empty['groups']===[],'Empty inventory');
echo "Dashboard statistics tests passed\n";
