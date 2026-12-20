<?php
declare(strict_types=1);
require_once __DIR__.'/../src/db.php';
require_once __DIR__.'/../src/csv.php';
function stream(string $content){$s=fopen('php://temp','w+');fwrite($s,$content);rewind($s);return $s;}
$db=get_connection();
$db->beginTransaction();
try {
    if(import_csv($db,'vlans',stream("name,tag\nTest CSV,388\n"))!==1)throw new RuntimeException('VLAN import');
    import_csv($db,'networks',stream("name,cidr,vlan_tag\nTest CSV net,198.51.100.0/24,388\n"));
    import_csv($db,'devices',stream("name,ip,network_cidr,notes\n=1+1,198.51.100.5,198.51.100.0/24,Synthetic\n"));
    $out=fopen('php://temp','w+');export_csv($db,'devices',$out);rewind($out);
    if(!str_contains(stream_get_contents($out),"'=1+1"))throw new RuntimeException('Spreadsheet safety');
    foreach(["bad,header\na,b\n","name,ip,network_cidr,notes\nBad,203.0.113.1,198.51.100.0/24,Outside\n"] as $bad){
        try{import_csv($db,'devices',stream($bad));throw new RuntimeException('Invalid CSV accepted');}
        catch(InvalidArgumentException $expected){}
    }
    echo "CSV integration tests passed\n";
} finally {$db->rollBack();}
