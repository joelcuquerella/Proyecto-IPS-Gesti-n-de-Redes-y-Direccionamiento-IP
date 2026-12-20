<?php
declare(strict_types=1);
require_once __DIR__.'/../src/db.php';
if (PHP_SAPI!=='cli') exit(1);
$db=get_connection();
foreach(explode(';',file_get_contents(__DIR__.'/../database/schema.sql')) as $sql) {
    if(trim($sql)!=='') $db->exec($sql);
}
echo "Schema initialized or upgraded.\n";
