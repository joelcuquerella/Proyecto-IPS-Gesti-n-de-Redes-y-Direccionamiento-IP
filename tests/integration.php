<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/inventory.php';
function expect_invalid(callable $fn): void {
    try { $fn(); throw new RuntimeException('Expected validation failure'); }
    catch (InvalidArgumentException $expected) {}
}
$db=get_connection();
$db->beginTransaction();
try {
    save_inventory($db,'vlans',['name'=>'Test VLAN','tag'=>'333']);
    $v=(int)$db->lastInsertId();
    save_inventory($db,'networks',['name'=>'Test net','cidr'=>'192.0.2.20/24','vlan_id'=>$v]);
    $n=(int)$db->lastInsertId();
    save_inventory($db,'devices',['name'=>'Tester','network_id'=>$n,'ip'=>'192.0.2.14']);
    $d=(int)$db->lastInsertId();
    if (rows($db,'SELECT ip FROM devices WHERE id=?',[$d])[0]['ip'] !== '192.0.2.14') throw new RuntimeException('Device not saved');
    expect_invalid(fn()=>save_inventory($db,'devices',['name'=>'Bad','network_id'=>$n,'ip'=>'198.51.100.1']));
    expect_invalid(fn()=>save_inventory($db,'networks',['name'=>'Overlap','cidr'=>'192.0.2.128/25']));
    expect_invalid(fn()=>save_inventory($db,'networks',['id'=>$n,'name'=>'Bad change','cidr'=>'198.51.100.0/24']));
    save_inventory($db,'devices',['id'=>$d,'name'=>'Updated','network_id'=>$n,'ip'=>'192.0.2.15']);
    if (rows($db,'SELECT name FROM devices WHERE id=?',[$d])[0]['name']!=='Updated') throw new RuntimeException('Update failed');
    try { delete_inventory($db,'networks',$n); throw new RuntimeException('Foreign key not enforced'); }
    catch (PDOException $expected) {}
    delete_inventory($db,'devices',$d);
    delete_inventory($db,'networks',$n);
    delete_inventory($db,'vlans',$v);
    echo "Inventory integration tests passed\n";
} finally { $db->rollBack(); }
