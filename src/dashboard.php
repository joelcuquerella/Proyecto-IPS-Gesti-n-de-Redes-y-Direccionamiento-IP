<?php
declare(strict_types=1);
require_once __DIR__.'/map.php';

function dashboard_stats(array $networks,array $vlans,array $devices):array {
    $byNetwork=[];
    foreach($devices as $device) $byNetwork[(int)$device['network_id']][]=$device;
    $groups=[];
    foreach($vlans as $v) $groups[(int)$v['id']]=['id'=>(int)$v['id'],'label'=>$v['name'],'tag'=>$v['tag'],'networks'=>0,'devices'=>0];
    $groups[0]=['id'=>0,'label'=>'Sin VLAN','tag'=>null,'networks'=>0,'devices'=>0];
    $families=[4=>['networks'=>0,'devices'=>0],6=>['networks'=>0,'devices'=>0]];
    $usage=[];$conflicts=0;$empty=0;
    foreach($networks as $net){
        $cidr=parse_cidr($net['cidr']);
        $registered=subnet_assignments($cidr,$byNetwork[(int)$net['id']]??[]);
        $s=subnet_usage($cidr,$registered);
        $family=$cidr['version'];
        $count=$s['registered'];
        $families[$family]['networks']++;
        $families[$family]['devices']+=$count;
        $key=(int)($net['vlan_id']??0);
        if(!isset($groups[$key])) $key=0;
        $groups[$key]['networks']++;
        $groups[$key]['devices']+=$count;
        $conflicts+=$s['conflicts'];
        if($count===0)$empty++;
        $usage[]=$s+['id'=>(int)$net['id'],'name'=>$net['name'],'version'=>$family,'tag'=>$net['tag']??null];
    }
    usort($usage,fn($a,$b)=>($b['percent']<=>$a['percent'])?:($b['registered']<=>$a['registered'])?:strnatcasecmp($a['name'],$b['name']));
    if(!$groups[0]['networks'])unset($groups[0]);
    usort($groups,fn($a,$b)=>($b['devices']<=>$a['devices'])?:($b['networks']<=>$a['networks'])?:($a['id']<=>$b['id']));
    return ['networks'=>count($networks),'vlans'=>count($vlans),'devices'=>count($devices),'conflicts'=>$conflicts,'empty'=>$empty,'families'=>$families,'groups'=>$groups,'usage'=>$usage];
}
function dash_percent(float $value):string {
    if($value>0 && $value<0.01)return '< 0,01 %';
    return number_format($value,2,',','.').' %';
}
function dash_count(int|string $number):string {return preg_replace('/\B(?=(\d{3})+(?!\d))/','.',(string)$number);}
