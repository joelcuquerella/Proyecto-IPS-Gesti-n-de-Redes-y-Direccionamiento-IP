<?php
declare(strict_types=1);
require_once __DIR__.'/../src/map.php';
function verify(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
function dev(string $ip):array{return ['id'=>1,'ip'=>$ip,'name'=>'Test device'];}

$m=subnet_map(parse_cidr('192.0.2.0/26'),[dev('192.0.2.12')]);
verify($m['total']==='64' && $m['free']==='61' && $m['occupied']===1 && $m['reserved']===2,'IPv4 counts');
verify(count($m['cells'])===64 && $m['cells'][12]['state']==='occupied' && $m['cells'][0]['state']==='reserved' && $m['cells'][63]['state']==='reserved','IPv4 states');
verify($m['next']===null && $m['previous']===null,'single page');

$m=subnet_map(parse_cidr('192.0.2.0/24'),[dev('192.0.2.0'),dev('192.0.2.200')],'192.0.2.199');
verify($m['start']==='192.0.2.192' && $m['end']==='192.0.2.255','page alignment');
verify($m['previous']==='192.0.2.128' && $m['next']===null,'last page');
verify($m['cells'][8]['state']==='occupied' && $m['conflicts']===1 && $m['reserved']===1 && $m['free']==='253','conflict counts');
$m=subnet_map(parse_cidr('192.0.2.0/24'),[dev('192.0.2.0')]);
verify($m['cells'][0]['state']==='conflict' && $m['next']==='192.0.2.64','conflict cell and next');
verify(subnet_map(parse_cidr('192.0.2.0/31'),[])['free']==='2','point-to-point');
verify(subnet_map(parse_cidr('192.0.2.7/32'),[dev('192.0.2.7')])['free']==='0','single IPv4');
verify(subnet_map(parse_cidr('2001:db8::7/128'),[])['free']==='1','single IPv6');

$m=subnet_map(parse_cidr('2001:db8::/64'),[dev('2001:db8::12')]);
verify($m['total']==='18446744073709551616' && $m['free']==='18446744073709551615','exact IPv6 capacity');
verify($m['cells'][18]['state']==='occupied' && $m['next']==='2001:db8::40','IPv6 page');
$m=subnet_map(parse_cidr('::/0'),[],'ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff');
verify($m['total']==='340282366920938463463374607431768211456','IPv6 /0 capacity');
verify($m['end']==='ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff' && count($m['cells'])===64 && $m['next']===null,'IPv6 overflow safe');
verify(subnet_map(parse_cidr('10.0.0.0/8'),[],'10.0.1.1')['previous']==='10.0.0.192','carry across octets');
try{subnet_map(parse_cidr('192.0.2.0/24'),[],'198.51.100.1');throw new RuntimeException('Out of subnet accepted');}catch(InvalidArgumentException $expected){}
echo "Subnet map tests passed\n";
