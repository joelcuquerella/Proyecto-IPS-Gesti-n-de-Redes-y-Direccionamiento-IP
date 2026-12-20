<?php
declare(strict_types=1);
require_once __DIR__.'/ip.php';

const MAP_PAGE_SIZE = 64;

// Operate on packed network-order bytes, avoiding platform integer limits for IPv6.
function adjacent_address(string $bytes, int $direction): ?string {
    if($direction!==1 && $direction!==-1) throw new InvalidArgumentException('Invalid direction.');
    for($i=strlen($bytes)-1;$i>=0;$i--){
        $n=ord($bytes[$i])+$direction;
        if($n>=0 && $n<=255){$bytes[$i]=chr($n);return $bytes;}
        $bytes[$i]=chr($direction===1?0:255);
    }
    return null;
}

function pow2_decimal(int $exponent): string {
    if($exponent<0 || $exponent>128) throw new InvalidArgumentException('Invalid exponent.');
    $digits='1';
    for($i=0;$i<$exponent;$i++){
        $carry=0;
        for($j=strlen($digits)-1;$j>=0;$j--){
            $n=(int)$digits[$j]*2+$carry;
            $digits[$j]=(string)($n%10);
            $carry=intdiv($n,10);
        }
        if($carry) $digits=$carry.$digits;
    }
    return $digits;
}

function decimal_subtract_count(string $digits,int $count): string {
    if($count<0) throw new InvalidArgumentException('Invalid count.');
    $sub=(string)$count;
    $borrow=0;
    for($i=strlen($digits)-1,$j=strlen($sub)-1;$i>=0;$i--,$j--){
        $n=(int)$digits[$i]-($j>=0?(int)$sub[$j]:0)-$borrow;
        $borrow=$n<0?1:0;
        $digits[$i]=(string)($n+($borrow?10:0));
    }
    if($borrow || $j>=0) throw new InvalidArgumentException('Count exceeds address capacity.');
    return ltrim($digits,'0')?:'0';
}

function protocol_reservation(array $network,string $bytes): ?string {
    if($network['version']!==4 || $network['prefix']>=31) return null;
    if($bytes===$network['first']) return 'Dirección de red';
    if($bytes===$network['last']) return 'Broadcast';
    return null;
}

function subnet_assignments(array $network,array $devices):array {
    $assigned=[];
    foreach($devices as $device){
        $ip=canonical_ip($device['ip']);
        if(!contains_ip($network,$ip)) continue;
        $assigned[bin2hex(ip_bytes($ip))]=$device;
    }
    return $assigned;
}

function subnet_usage(array $network,array $assigned):array {
    $conflicts=0;
    foreach($assigned as $key=>$device){
        if(protocol_reservation($network,hex2bin((string)$key))!==null) $conflicts++;
    }
    $reserved=($network['version']===4 && $network['prefix']<31?2:0)-$conflicts;
    $total=pow2_decimal($network['host_bits']);
    $registered=count($assigned);
    $free=decimal_subtract_count($total,$registered+$reserved);
    return [
        'cidr'=>$network['cidr'],'total'=>$total,'registered'=>$registered,
        'occupied'=>$registered-$conflicts,'reserved'=>$reserved,'conflicts'=>$conflicts,'free'=>$free,
        'percent'=>$registered/(2**$network['host_bits'])*100
    ];
}

function subnet_map(array $network,array $devices,?string $jump=null):array {
    $assigned=subnet_assignments($network,$devices);
    $usage=subnet_usage($network,$assigned);
    $start=$network['first'];
    if($jump!==null && $jump!==''){
        $ip=canonical_ip($jump);
        if(!contains_ip($network,$ip)) throw new InvalidArgumentException('La dirección no pertenece a la subred seleccionada.');
        $start=mask_ip(ip_bytes($ip),max($network['prefix'],strlen($start)*8-6));
    }
    $cells=[];$cursor=$start;
    for($i=0;$i<MAP_PAGE_SIZE && $cursor!==null && strcmp($cursor,$network['last'])<=0;$i++){
        $device=$assigned[bin2hex($cursor)]??null;
        $reservation=protocol_reservation($network,$cursor);
        $cells[]=[
            'ip'=>inet_ntop($cursor),
            'state'=>$device?($reservation?'conflict':'occupied'):($reservation?'reserved':'free'),
            'device'=>$device,
            'reservation'=>$reservation
        ];
        $cursor=adjacent_address($cursor,1);
    }
    $previous=null;
    if($start!==$network['first']){
        $before=adjacent_address($start,-1);
        $previous=inet_ntop(mask_ip($before,max($network['prefix'],strlen($start)*8-6)));
    }
    return $usage + [
        'cells'=>$cells,'previous'=>$previous,
        'next'=>$cursor!==null && strcmp($cursor,$network['last'])<=0?inet_ntop($cursor):null,
        'start'=>inet_ntop($start),'end'=>$cells[count($cells)-1]['ip'],
    ];
}
