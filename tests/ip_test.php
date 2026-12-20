<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/ip.php';
function check(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
$a = parse_cidr('192.0.2.19/24');
check($a['cidr']==='192.0.2.0/24','IPv4 normalization');
check(inet_ntop($a['last'])==='192.0.2.255','IPv4 end');
check(contains_ip($a,'192.0.2.55'),'IPv4 membership');
check(!contains_ip($a,'192.0.3.1'),'IPv4 outside');
check(cidr_overlaps($a,parse_cidr('192.0.2.128/25')),'nested overlap');
check(!cidr_overlaps($a,parse_cidr('192.0.3.0/24')),'adjacent');
$b = parse_cidr('2001:db8:0:1::abcd/64');
check($b['cidr']==='2001:db8:0:1::/64','IPv6 normalization');
check(contains_ip($b,'2001:db8:0:1::1'),'IPv6 membership');
check(!contains_ip($b,'2001:db8:0:2::1'),'IPv6 outside');
check(!cidr_overlaps($a,$b),'mixed families');
check(canonical_ip('2001:0db8::1')==='2001:db8::1','IPv6 canonical');
check(parse_cidr('255.255.255.255/0')['cidr']==='0.0.0.0/0','zero prefix');
check(inet_ntop(parse_cidr('::/0')['last'])==='ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff','IPv6 zero prefix');
foreach (['192.0.2.1/33','::/129','bad/12','1.2.3.4/-1','1.2.3.4'] as $bad) {
    try { parse_cidr($bad); throw new RuntimeException('Invalid CIDR accepted: '.$bad); }
    catch (InvalidArgumentException $expected) {}
}
echo "IP tests passed\n";
